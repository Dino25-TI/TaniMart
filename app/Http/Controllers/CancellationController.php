<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderCancellationApproval;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CancellationController extends Controller
{
    private const MAX_ATTEMPTS = 3;
    private const MAX_MIDTRANS_ATTEMPTS = 5;

    public function requestCancel(Request $request, Order $order)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $locked->user_id === (int) auth()->id(),
                403
            );

            if (
                $locked->shipped_at !== null ||
                in_array($locked->status, [
                    'dikirim',
                    'selesai',
                    'dibatalkan',
                    'batal',
                ], true)
            ) {
                return [
                    'error',
                    'Pesanan sudah tidak bisa dibatalkan.',
                ];
            }

            // Pembayaran digital belum lunas.
            if ($this->isUnpaidDigital($locked)) {
                $payment = DB::table('midtrans_payments')
                    ->where('order_id', $locked->id)
                    ->lockForUpdate()
                    ->first();

                if ($payment) {
                    if ($locked->midtrans_cancel_requested_at !== null) {
                        return [
                            'existing',
                            'Permintaan pembatalan sudah tercatat.',
                        ];
                    }

                    DB::table('orders')
                        ->where('id', $locked->id)
                        ->update([
                            'midtrans_cancel_requested_at' => now(),
                            'midtrans_cancel_attempts' => 0,
                            'midtrans_cancel_last_attempt_at' => null,
                            'cancellation_reason' => $data['reason'],
                        ]);

                    return [
                        'queued',
                        'Permintaan pembatalan dicatat.',
                    ];
                }
            }

            // Pembatalan langsung jika belum ada transaksi
            // Midtrans atau pesanan masih bisa dibatalkan.
            if (in_array($locked->status, [
                'belum_bayar',
                'pending',
                'dikemas',
            ], true)) {
                $this->restoreStockIfNeeded($locked);

                $locked->update([
                    'status' => 'dibatalkan',
                    'cancellation_reason' => $data['reason'],
                    'inventory_deducted' => false,
                    'refund_status' => $locked->paid_at
                        ? 'pending'
                        : null,
                ]);

                return [
                    'success',
                    $locked->paid_at
                        ? 'Pesanan dibatalkan. Refund harus diproses terpisah.'
                        : 'Pesanan berhasil dibatalkan tanpa persetujuan penjual.',
                ];
            }

            // Pengajuan pembatalan untuk pesanan diproses.
            if ($locked->status !== 'diproses') {
                return [
                    'error',
                    'Status pesanan tidak mendukung pembatalan.',
                ];
            }

            $approvals = $locked->cancellationApprovals()->get();

            if (
                $approvals->contains('status', 'pending') &&
                !$approvals->contains('status', 'rejected')
            ) {
                return [
                    'error',
                    'Permintaan sebelumnya masih menunggu keputusan penjual.',
                ];
            }

            $attempts = (int) $locked->cancellation_attempts;

            if ($attempts >= self::MAX_ATTEMPTS) {
                return [
                    'error',
                    'Batas maksimal 3 pengajuan pembatalan tercapai.',
                ];
            }

            $sellerIds = $locked->items()->pluck('seller_id');

            if (
                $sellerIds->isEmpty() ||
                $sellerIds->contains(null)
            ) {
                return [
                    'error',
                    'Penjual belum teridentifikasi. Hubungi admin.',
                ];
            }

            $locked->cancellationApprovals()->delete();

            foreach ($sellerIds->unique() as $sellerId) {
                OrderCancellationApproval::create([
                    'order_id' => $locked->id,
                    'seller_id' => $sellerId,
                    'status' => 'pending',
                ]);
            }

            DB::table('orders')
                ->where('id', $locked->id)
                ->update([
                    'cancellation_attempts' => $attempts + 1,
                    'cancellation_reason' => $data['reason'],
                ]);

            foreach ($sellerIds->unique() as $sellerId) {
                app(\App\Services\MarketplaceActivity::class)->notify($sellerId,
                    "order-{$locked->id}-cancellation-" . ($attempts + 1),
                    "Pengajuan pembatalan {$locked->order_number} menunggu tanggapan Anda.", '/pesanan-masuk');
            }
            app(\App\Services\MarketplaceActivity::class)->audit('order', $locked->id, 'cancellation-requested', $data['reason']);
            return [
                'success',
                'Pengajuan pembatalan ke-' . ($attempts + 1) .
                    ' dari 3 terkirim. Menunggu persetujuan penjual.',
            ];
        }, 3);

        // Permintaan baru langsung dicoba satu kali.
        if ($result[0] === 'queued') {
            $processed = $this->processQueuedCancellation($order);

            if ($processed[0] === 'success') {
                return back()->with('success', $processed[1]);
            }

            if ($processed[0] === 'paid') {
                return back()->with('error', $processed[1]);
            }

            return back()->with(
                'success',
                'Permintaan pembatalan tercatat. Midtrans belum ' .
                'mengonfirmasi; sistem akan mencoba ulang otomatis. ' .
                'Stok tetap dicadangkan.'
            );
        }

        // Pembeli tidak membuat antrean duplikat.
        if ($result[0] === 'existing') {
            $fresh = $order->fresh();

            $exhausted =
                (int) $fresh->midtrans_cancel_attempts >=
                self::MAX_MIDTRANS_ATTEMPTS;

            return back()->with(
                $exhausted ? 'error' : 'success',
                $exhausted
                    ? 'Pembatalan belum berhasil setelah 5 percobaan. Hubungi admin.'
                    : 'Pembatalan masih diproses otomatis. Stok tetap dicadangkan.'
            );
        }

        return back()->with($result[0], $result[1]);
    }

    /*
    |--------------------------------------------------------------------------
    | KEPUTUSAN PENJUAL
    |--------------------------------------------------------------------------
    */
    public function review(Request $request, Order $order)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);

        $result = DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $approval = OrderCancellationApproval::where(
                'order_id',
                $locked->id
            )
                ->where('seller_id', auth()->id())
                ->lockForUpdate()
                ->first();

            abort_unless($approval !== null, 403);

            if (
                $locked->status !== 'diproses' ||
                $locked->shipped_at !== null
            ) {
                return [
                    'error',
                    'Pesanan sudah tidak bisa dibatalkan.',
                ];
            }

            if (
                $locked->cancellationApprovals()
                    ->where('status', 'rejected')
                    ->exists()
            ) {
                return [
                    'error',
                    'Pengajuan ini sudah ditolak.',
                ];
            }

            if ($approval->status !== 'pending') {
                return [
                    'error',
                    'Keputusan sudah tercatat.',
                ];
            }

            if ($data['decision'] === 'reject') {
                $approval->update([
                    'status' => 'rejected',
                ]);
                app(\App\Services\MarketplaceActivity::class)->notify($locked->user_id,
                    "order-{$locked->id}-cancellation-{$locked->cancellation_attempts}-rejected",
                    "Pengajuan pembatalan {$locked->order_number} ditolak penjual.", '/pesanan-saya');
                app(\App\Services\MarketplaceActivity::class)->audit('order', $locked->id, 'cancellation-rejected');

                return [
                    'success',
                    'Permintaan ditolak. Pembeli dapat mengajukan lagi hingga 3 kali.',
                ];
            }

            if (
                $this->usesMidtrans($locked) &&
                !$locked->paid_at
            ) {
                return [
                    'error',
                    'Pembayaran digital belum terverifikasi. Hubungi admin.',
                ];
            }

            $approval->update([
                'status' => 'approved',
            ]);

            $waiting = $locked->cancellationApprovals()
                ->where('status', '!=', 'approved')
                ->exists();

            if ($waiting) {
                return [
                    'success',
                    'Persetujuan tercatat. Menunggu penjual lain.',
                ];
            }

            $this->restoreStockIfNeeded($locked);

            $locked->update([
                'status' => 'dibatalkan',
                'inventory_deducted' => false,
                'refund_status' => $locked->paid_at
                    ? 'pending'
                    : null,
            ]);

            return [
                'success',
                $locked->paid_at
                    ? 'Pembatalan disetujui. Refund harus diproses terpisah.'
                    : 'Pembatalan disetujui dan stok telah dikembalikan.',
            ];
        }, 3);

        return back()->with($result[0], $result[1]);
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN JENIS PEMBAYARAN
    |--------------------------------------------------------------------------
    */
    private function usesMidtrans(Order $order): bool
    {
        return in_array($order->payment_method, [
            'Transfer Bank',
            'QRIS / E-Wallet',
        ], true);
    }

    private function isUnpaidDigital(Order $order): bool
    {
        return $this->usesMidtrans($order)
            && $order->paid_at === null
            && in_array($order->status, [
                'belum_bayar',
                'pending',
            ], true);
    }

    /*
    |--------------------------------------------------------------------------
    | PEMROSESAN ANTREAN PEMBATALAN
    |--------------------------------------------------------------------------
    */
    public function processQueuedCancellation(Order $order): array
    {
        $claimed = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (
                !$locked ||
                $locked->midtrans_cancel_requested_at === null ||
                !$this->isUnpaidDigital($locked)
            ) {
                return [
                    'skip',
                    'Tidak ada pembatalan aktif.',
                ];
            }

            if (
                (int) $locked->midtrans_cancel_attempts >=
                self::MAX_MIDTRANS_ATTEMPTS
            ) {
                return [
                    'exhausted',
                    'Pembatalan memerlukan pemeriksaan admin.',
                ];
            }

            if (
                $locked->midtrans_cancel_last_attempt_at !== null &&
                \Illuminate\Support\Carbon::parse(
                    $locked->midtrans_cancel_last_attempt_at
                )->greaterThan(now()->subMinutes(5))
            ) {
                return [
                    'skip',
                    'Belum waktunya melakukan retry.',
                ];
            }

            $payment = DB::table('midtrans_payments')
                ->where('order_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                return [
                    'error',
                    'Catatan pembayaran Midtrans tidak ditemukan.',
                ];
            }

            DB::table('orders')
                ->where('id', $locked->id)
                ->update([
                    'midtrans_cancel_attempts' =>
                        (int) $locked->midtrans_cancel_attempts + 1,
                    'midtrans_cancel_last_attempt_at' => now(),
                ]);

            return [
                'ready',
                $locked,
                $payment,
                (string) (
                    $locked->cancellation_reason
                    ?: 'Dibatalkan oleh pembeli.'
                ),
            ];
        }, 3);

        if ($claimed[0] !== 'ready') {
            return $claimed;
        }

        try {
            return $this->cancelUnpaidDigitalPayment(
                $claimed[1],
                $claimed[2],
                $claimed[3]
            );
        } catch (Throwable $e) {
            Log::error('Midtrans queued cancellation failed', [
                'order_id' => $order->id,
                'error_type' => get_class($e),
            ]);

            return [
                'error',
                'Midtrans belum bisa memproses pembatalan.',
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI STATUS GATEWAY
    |--------------------------------------------------------------------------
    */
    private function apiStatus($response, Order $order): ?string
    {
        if (!$response->successful()) {
            return null;
        }

        if (
            (string) $response->json('order_id') !==
            (string) $order->order_number
        ) {
            return null;
        }

        $amount = $response->json('gross_amount');

        if (
            !is_numeric($amount) ||
            round((float) $amount, 2) !==
                round((float) $order->total, 2)
        ) {
            return null;
        }

        return (string) $response->json('transaction_status');
    }

    private function transactionNotStarted($response): bool
    {
        if ($response->status() === 404) {
            return true;
        }

        return $response->successful()
            && $response->json('transaction_status') === null
            && str_contains(
                strtolower((string) $response->json('status_message')),
                "transaction doesn't exist"
            );
    }

    /*
    |--------------------------------------------------------------------------
    | PEMBATALAN PEMBAYARAN MIDTRANS
    |--------------------------------------------------------------------------
    */
    private function cancelUnpaidDigitalPayment(
        Order $order,
        $payment,
        string $reason
    ): array {
        $key = config('midtrans.server_key');

        if (!$key) {
            return [
                'error',
                'Server Key Midtrans belum tersedia.',
            ];
        }

        $production = filter_var(
            config('midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN
        );

        $apiBase = $production
            ? 'https://api.midtrans.com/v2/'
            : 'https://api.sandbox.midtrans.com/v2/';

        $url = $apiBase .
            rawurlencode((string) $order->order_number);

        $api = Http::withBasicAuth($key, '')
            ->acceptJson()
            ->timeout(12);

        $response = $api->get($url . '/status');

        // Snap token sudah dibuat, tetapi transaksi
        // mungkin belum dipilih metode pembayarannya.
        if ($this->transactionNotStarted($response)) {
            if (empty($payment->snap_token)) {
                return [
                    'error',
                    'Sesi Snap belum tersedia; tidak aman membatalkan.',
                ];
            }

            return $this->cancelUnstartedSnapSession(
                $order,
                $payment,
                $reason,
                $key,
                $production
            );
        }

        $status = $this->apiStatus($response, $order);

        if ($status === null) {
            return [
                'error',
                'Status pembayaran Midtrans tidak dapat diverifikasi.',
            ];
        }

        // Jika pending, coba Cancel API.
        if ($status === 'pending') {
            $cancelResponse = $api->post(
                $url . '/cancel'
            );



if (!$cancelResponse->successful()) {

    Log::warning('Midtrans Cancel API belum berhasil', [
        'order_id' => $order->id,
        'order_number' => $order->order_number,
        'http_status' => $cancelResponse->status(),
        'midtrans_status_code' => $cancelResponse->json('status_code'),
        'midtrans_status_message' => $cancelResponse->json('status_message'),
    ]);

    // Pastikan transaksi masih pending di Midtrans.
    // Jangan menggunakan status lokal saja.
    $latestResponse = $api->get($url . '/status');

    $latestStatus = $this->apiStatus(
        $latestResponse,
        $order
    );

    if ($latestStatus === 'pending') {

        // Jalur alternatif jika Cancel API gagal.
        $expireResponse = $api->post($url . '/expire');

        Log::info('Midtrans Expire API fallback', [
            'order_id' => $order->id,
            'http_status' => $expireResponse->status(),
            'midtrans_status_code' => $expireResponse->json('status_code'),
            'midtrans_status_message' => $expireResponse->json('status_message'),
        ]);
    }
}



            // Konfirmasi ulang dari Midtrans.
            // Jangan percaya respons POST saja.
            $response = $api->get(
                $url . '/status'
            );

            $status = $this->apiStatus(
                $response,
                $order
            );
        }

        // Status terminal gagal telah dikonfirmasi.
        if (in_array($status, [
            'cancel',
            'expire',
            'deny',
        ], true)) {
            $synced = app(
                MidtransPaymentController::class
            )->synchronizeFromConsole($order);

            $fresh = $order->fresh();

            if ($fresh && $fresh->paid_at !== null && in_array($synced, ['settlement', 'capture'], true)) {
                return [
                    'paid',
                    'Pembayaran sudah berhasil. Pembatalan membutuhkan proses refund.',
                ];
            }

            if (
                !in_array($synced, [
                    'cancel',
                    'expire',
                    'deny',
                ], true) ||
                !$fresh ||
                !in_array($fresh->status, [
                    'dibatalkan',
                    'batal',
                ], true) ||
                $fresh->paid_at !== null
            ) {
                return [
                    'error',
                    'Status pembayaran berubah saat sinkronisasi.',
                ];
            }

            DB::transaction(function () use ($order, $reason) {
                $locked = Order::whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    in_array($locked->status, [
                        'dibatalkan',
                        'batal',
                    ], true) &&
                    $locked->paid_at === null
                ) {
                    $locked->update([
                        'cancellation_reason' => $reason,
                    ]);
                }
            }, 3);

            return [
                'success',
                'Pesanan dan pembayaran Midtrans telah dibatalkan.',
            ];
        }

        // Pembayaran telanjur berhasil.
        if (in_array($status, [
            'settlement',
            'capture',
        ], true)) {
            app(
                MidtransPaymentController::class
            )->synchronizeFromConsole($order);

            return [
                'paid',
                'Pembayaran sudah berhasil. Pembatalan membutuhkan proses refund.',
            ];
        }

        return [
            'error',
            'Midtrans belum mengonfirmasi pembatalan. Sistem akan mencoba lagi.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PEMBATALAN SNAP SEBELUM TRANSAKSI DIMULAI
    |--------------------------------------------------------------------------
    */
    private function cancelUnstartedSnapSession(
        Order $order,
        $payment,
        string $reason,
        string $key,
        bool $production
    ): array {
        $base = $production
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $url = $base .
            '/snap/v1/transactions/' .
            rawurlencode((string) $payment->snap_token) .
            '/cancel';

        $response = Http::withHeaders([
            'Authorization' => $key,
        ])
            ->acceptJson()
            ->timeout(12)
            ->post($url);

        if (
            !$response->successful() ||
            !$response->json('canceled_at')
        ) {
            Log::warning(
                'Pembatalan sesi Snap belum terkonfirmasi',
                [
                    'order_id' => $order->id,
                    'http_status' => $response->status(),
                ]
            );

            return [
                'error',
                'Sesi Snap belum berhasil dibatalkan.',
            ];
        }

        return DB::transaction(function () use (
            $order,
            $payment,
            $reason
        ) {
            $locked = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentPayment = DB::table('midtrans_payments')
                ->where('order_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if (
                !$this->isUnpaidDigital($locked) ||
                !$currentPayment ||
                !hash_equals(
                    (string) $payment->snap_token,
                    (string) $currentPayment->snap_token
                ) ||
                $currentPayment->transaction_status !== 'pending'
            ) {
                return [
                    'error',
                    'Status transaksi telah berubah.',
                ];
            }

            $this->restoreStockIfNeeded($locked);

            $locked->update([
                'status' => 'dibatalkan',
                'inventory_deducted' => false,
                'cancellation_reason' => $reason,
                'refund_status' => null,
            ]);

            DB::table('midtrans_payments')
                ->where('order_id', $locked->id)
                ->update([
                    'transaction_status' => 'cancel',
                    'updated_at' => now(),
                ]);

            return [
                'success',
                'Pesanan dan sesi Snap sudah dibatalkan.',
            ];
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGEMBALIAN STOK
    |--------------------------------------------------------------------------
    */
    private function restoreStockIfNeeded(Order $order): void
    {
        if (!$order->inventory_deducted) {
            return;
        }

        $items = $order->items()
            ->orderBy('product_id')
            ->get();

        foreach ($items as $item) {
            if (
                !$item->product_id ||
                (int) $item->quantity < 1
            ) {
                throw ValidationException::withMessages([
                    'pesanan' =>
                        'Item pesanan tidak valid. Hubungi admin.',
                ]);
            }

            $product = Product::whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    'pesanan' =>
                        'Produk pesanan tidak ditemukan. Hubungi admin.',
                ]);
            }

            $product->increment(
                'stock',
                (int) $item->quantity
            );
        }
    }
}
