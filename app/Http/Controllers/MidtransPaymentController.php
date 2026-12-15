<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\MidtransRefundProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class MidtransPaymentController extends Controller
{
    private function configure(): void
    {
        $serverKey = config('midtrans.server_key');

        if (!$serverKey || !$this->clientKey()) {
            abort(503, 'Kredensial Midtrans belum lengkap.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = filter_var(
            config('midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN
        );
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    private function clientKey(): ?string
    {
        return config('midtrans.client_key');
    }

    private function authorizeBuyer(Order $order): void
    {
        abort_unless(
            auth()->check() &&
            (int) $order->user_id === (int) auth()->id(),
            403
        );
    }

    private function isDigital(Order $order): bool
    {
        return in_array($order->payment_method, [
            'Transfer Bank',
            'QRIS / E-Wallet',
        ], true);
    }

    private function isWaiting(Order $order): bool
    {
        return in_array($order->status, [
            'belum_bayar',
            'pending',
        ], true);
    }

    private function paymentRecord(Order $order)
    {
        return DB::table('midtrans_payments')
            ->where('order_id', $order->id)
            ->first();
    }

    /**
     * Kompatibel dengan tombol Bayar lama di Pesanan Saya.
     */
    public function legacyPay(Order $order)
    {
        $this->authorizeBuyer($order);

if (
    $order->midtrans_cancel_requested_at !== null &&
    $order->paid_at === null
) {
    return redirect()
        ->route('pesanan.saya')
        ->with(
            'error',
            'Pembatalan pesanan sedang diproses. ' .
            'Kamu tidak dapat membuka pembayaran baru.'
        );
}

        if (!$this->isDigital($order)) {
            return back()->with(
                'error',
                'Metode pembayaran pesanan ini tidak didukung Midtrans.'
            );
        }

        if (!$this->isWaiting($order)) {
            return back()->with(
                'error',
                'Pesanan ini tidak sedang menunggu pembayaran.'
            );
        }

        return redirect()->route('midtrans.show', $order);
    }

    /**
     * Tampilkan halaman pembayaran pesanan toko.
     */
    public function show(Order $order)
    {
        $this->authorizeBuyer($order);

if (
    $order->midtrans_cancel_requested_at !== null &&
    $order->paid_at === null
) {
    return redirect()
        ->route('pesanan.saya')
        ->with(
            'error',
            'Pembatalan pesanan sedang diproses. ' .
            'Kamu tidak dapat membuka pembayaran baru.'
        );
}

        if (!$this->isDigital($order)) {
            return redirect()->route('pesanan.saya')->with(
                'error',
                'Metode pembayaran pesanan ini bukan pembayaran digital.'
            );
        }

        $payment = $this->paymentRecord($order);

        return view('midtrans.pay', compact('order', 'payment'));
    }

    /**
     * Buat dan simpan token Snap.
     */

public function prepare(Order $order)
{
    $this->authorizeBuyer($order);

    try {
        return DB::transaction(function () use ($order) {

            // Kunci pesanan agar proses pembuatan Snap
            // dan pembatalan tidak saling mendahului.
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang status dari database,
            // bukan menggunakan data order yang lama.
            if (
                $locked->midtrans_cancel_requested_at !== null
                && $locked->paid_at === null
            ) {
                return redirect()
                    ->route('pesanan.saya')
                    ->with(
                        'error',
                        'Pembatalan sedang diproses. ' .
                        'Pembayaran baru tidak dapat dibuat.'
                    );
            }

            if (
                !$this->isDigital($locked)
                || !$this->isWaiting($locked)
            ) {
                return redirect()
                    ->route('pesanan.saya')
                    ->with(
                        'error',
                        'Pesanan tidak dapat dibayar melalui Midtrans.'
                    );
            }

            // Periksa pembayaran setelah order dikunci.
            if ($locked->paymentDeadline()->lte(now())) {
                return redirect()->route('pesanan.saya')->with('error', 'Batas pembayaran sudah lewat. Pesanan sedang diperiksa untuk pembatalan.');
            }

            $existing = $this->paymentRecord($locked);

            if ($existing && $existing->snap_token) {
                return redirect()
                    ->route('midtrans.show', $locked);
            }

            $this->configure();

            $locked->load('items');

            $items = $locked->items
                ->map(function ($item) {
                    return [
                        'id' => (string) (
                            $item->product_id
                            ?: 'item-' . $item->id
                        ),
                        'price' => (int) $item->price,
                        'quantity' => (int) $item->quantity,
                        'name' => mb_substr(
                            (string) $item->product_name,
                            0,
                            50
                        ),
                    ];
                })
                ->all();

            // Untuk sementara, panggilan Midtrans
            // tetap di dalam transaksi agar pembatalan
            // tidak mendahului penyimpanan Snap token.

$token = Snap::getSnapToken([
    'transaction_details' => [
        'order_id' => $locked->order_number,
        'gross_amount' => (int) $locked->total,
    ],

    // Pembayaran otomatis kedaluwarsa
    // 30 menit setelah metode pembayaran dikonfirmasi.
    'expiry' => [
        'duration' => max(1, (int) ceil(now()->diffInSeconds($locked->paymentDeadline(), false) / 60)),
        'unit' => 'minutes',
    ],

    'customer_details' => [
        'first_name' => $locked->customer_name,
        'phone' => $locked->customer_phone,
    ],

    'item_details' => $items,
]);


            DB::table('midtrans_payments')
                ->updateOrInsert(
                    ['order_id' => $locked->id],
                    [
                        'order_number' => $locked->order_number,
                        'gross_amount' => (int) $locked->total,
                        'is_production' => filter_var(config('midtrans.is_production'), FILTER_VALIDATE_BOOLEAN),
                        'snap_token' => $token,
                        'transaction_status' => 'pending',
                        'updated_at' => now(),
                        'created_at' => $existing
                            ? $existing->created_at
                            : now(),
                    ]
                );

            return redirect()
                ->route('midtrans.show', $locked);
        });

    } catch (Throwable $e) {
        Log::error('Midtrans Snap preparation failed', [
            'order_id' => $order->id,
            'error_type' => get_class($e),
        ]);

        return redirect()
            ->route('midtrans.show', $order)
            ->with(
                'error',
                'Gagal menyiapkan pembayaran. ' .
                'Silakan coba kembali.'
            );
    }
}

    /**
     * Ambil status langsung dari API Midtrans.
     * Jangan mempercayai callback JavaScript sebagai bukti lunas.
     */

/**
 * Sinkronisasi pembayaran melalui Artisan Command.
 * Menggunakan mekanisme yang sama dengan webhook.
 */
public function synchronizeFromConsole(Order $order): string
{
    return $this->synchronize($order);
}



    private function synchronize(Order $order): string
    {
        $this->configure();

        $response = Transaction::status($order->order_number);

        $data = json_decode(json_encode($response), true);

        if (!is_array($data)) {
            throw new \RuntimeException(
                'Respons status Midtrans tidak valid.'
            );
        }

        if (
            (string) ($data['order_id'] ?? '') !==
            (string) $order->order_number
        ) {
            throw new \RuntimeException(
                'Nomor transaksi Midtrans tidak cocok.'
            );
        }

        $gatewayAmount = (string) ($data['gross_amount'] ?? '');

        if (
            $gatewayAmount === '' ||
            !is_numeric($gatewayAmount) ||
            round((float) $gatewayAmount, 2) !==
                round((float) $order->total, 2)
        ) {
            throw new \RuntimeException(
                'Nominal transaksi Midtrans tidak cocok.'
            );
        }

        $status = (string) (
            $data['transaction_status'] ?? 'unknown'
        );

        $fraud = (string) ($data['fraud_status'] ?? '');

        $isPaid = $status === 'settlement' ||
            ($status === 'capture' && $fraud === 'accept');

        return DB::transaction(function () use (
            $order,
            $data,
            $status,
            $isPaid
        ): string {
            $locked = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = DB::table('midtrans_payments')
                ->where('order_id', $locked->id)
                ->lockForUpdate()
                ->first();

            // Hanya sinkronkan pembayaran yang memang sudah
            // dibuat untuk pesanan tersebut oleh TaniMart.
            if (!$payment) {
                throw new \RuntimeException(
                    'Catatan pembayaran belum tersedia.'
                );
            }

            $failureStatuses = ['cancel', 'expire', 'deny'];

            // An older gateway response can reach this lock after a final status.
            if ($payment->paid_at !== null && ($status === 'pending' || in_array($status, $failureStatuses, true))) {
                return $payment->transaction_status;
            }

            if ($status === 'pending' && in_array($payment->transaction_status, $failureStatuses, true)) {
                return $payment->transaction_status;
            }

            if ($payment->transaction_status === 'refund' && $isPaid) {
                return 'refund';
            }

            if ($status === 'refund' && $payment->gateway_transaction_id
                && $payment->gateway_transaction_id !== ($data['transaction_id'] ?? null)) {
                throw new \RuntimeException('ID transaksi refund Midtrans tidak cocok.');
            }

            DB::table('midtrans_payments')
                ->where('order_id', $locked->id)
                ->update([
                    'transaction_status' => $status,
                    'gateway_transaction_id' =>
                        $data['transaction_id'] ?? null,
                    'paid_at' => $isPaid
                        ? ($payment->paid_at ?? now())
                        : $payment->paid_at,
                    'updated_at' => now(),
                ]);



            if ($isPaid && $this->isWaiting($locked)) {
                $locked->update([
                    'status' => 'dikemas',
                    'paid_at' => now(),
                ]);

            } elseif (
                $isPaid &&
                in_array($locked->status, [
                    'dibatalkan',
                    'batal',
                ], true)
            ) {
                // Pembayaran masuk setelah pesanan dibatalkan.
                // Jangan hidupkan kembali pesanan atau kurangi stok.

                $locked->update([
                    'paid_at' => $locked->paid_at ?? now(),
                    'refund_status' => $locked->refund_status ?? 'pending',
                ]);

                Log::warning('Payment succeeded for canceled order', [
                    'order_id' => $locked->id,
                    'refund_status' => $locked->refund_status,
                ]);

            } elseif (
                in_array($status, $failureStatuses, true) &&
                $this->isWaiting($locked) &&
                !$locked->paid_at
            ) {
                // Midtrans sudah mengonfirmasi pembayaran kedaluwarsa.
                // Lepaskan reservasi stok tepat satu kali.

                if ($locked->inventory_deducted) {
                    $items = $locked->items()
                        ->orderBy('product_id')
                        ->get();

                    foreach ($items as $item) {
                        if (
                            !$item->product_id ||
                            (int) $item->quantity < 1
                        ) {
                            throw new \RuntimeException(
                                'Item pesanan tidak valid untuk pemulihan stok.'
                            );
                        }

                        $product = Product::whereKey($item->product_id)
                            ->lockForUpdate()
                            ->first();

                        if (!$product) {
                            throw new \RuntimeException(
                                'Produk tidak ditemukan saat pemulihan stok.'
                            );
                        }

                        $product->increment(
                            'stock',
                            (int) $item->quantity
                        );
                    }
                }

                $locked->update([
                    'status' => 'dibatalkan',
                    'inventory_deducted' => false,


'cancellation_reason' =>
    $locked->midtrans_cancel_requested_at !== null
        ? (
            $locked->cancellation_reason
            ?: 'Dibatalkan atas permintaan pembeli.'
        )
        : [
            'expire' => 'Pembayaran Midtrans kedaluwarsa.',
            'cancel' => 'Transaksi Midtrans dibatalkan.',
            'deny' => 'Pembayaran Midtrans ditolak.',
        ][$status],


                ]);
            }
            if ($status === 'refund') {
                app(MidtransRefundProcessor::class)->confirmFromGateway($locked, $data);
            }

            return $status;
        }, 3);
    }

    /**
     * Pembeli mengecek status pembayaran secara manual
     * atau setelah callback Snap.
     */
    public function check(Order $order)
    {
        $this->authorizeBuyer($order);

        if (!$this->isDigital($order)) {
            return back()->with(
                'error',
                'Metode pembayaran pesanan ini tidak didukung Midtrans.'
            );
        }

        try {
            $status = $this->synchronize($order);

            if (in_array($status, [
                'settlement',
                'capture',
            ], true)) {
                $order->refresh();

                if ($order->paid_at) {
                    return redirect()
                        ->route('pesanan.saya', [
                            'tab' => 'dikemas',
                        ])
                        ->with(
                            'success',
                            'Pembayaran berhasil diverifikasi oleh Midtrans.'
                        );
                }
            }

            return redirect()->route('midtrans.show', $order)
                ->with(
                    'success',
                    'Status terbaru Midtrans: ' . $status
                );
        } catch (Throwable $e) {
            Log::warning('Midtrans status check failed', [
                'order_id' => $order->id,
                'error_type' => get_class($e),
            ]);

            return redirect()->route('midtrans.show', $order)
                ->with(
                    'error',
                    'Status belum dapat diverifikasi. Jika baru membuka popup tanpa memilih metode pembayaran, coba lagi setelah memilih metode.'
                );
        }
    }

    /**
     * Endpoint notifikasi publik dari Midtrans.
     * Harus dikecualikan dari CSRF dan tidak membutuhkan login.
     */
    public function webhook(Request $request)
    {
        $orderNumber = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $receivedSignature = $request->input('signature_key');

        if (
            !is_string($orderNumber) ||
            !is_string($statusCode) ||
            !is_string($grossAmount) ||
            !is_string($receivedSignature)
        ) {
            return response()->json([
                'message' => 'Invalid payload',
            ], 400);
        }

        $secret = config('midtrans.signature_secret_key');

        if (!$secret) {
            return response()->json([
                'message' => 'Webhook not configured',
            ], 503);
        }

        $expectedSignature = hash(
            'sha512',
            $orderNumber .
            $statusCode .
            $grossAmount .
            $secret
        );

        if (!hash_equals(
            $expectedSignature,
            $receivedSignature
        )) {
            return response()->json([
                'message' => 'Invalid signature',
            ], 403);
        }

        $order = Order::where(
            'order_number',
            $orderNumber
        )->first();

        if (!$order) {
            return response()->json([
                'message' => 'Order not found',
            ], 404);
        }

        if (!$this->isDigital($order)) {
            return response()->json([
                'message' => 'Not a digital payment',
            ], 400);
        }

        try {
            // Tetap konfirmasi langsung ke Midtrans.
            $status = $this->synchronize($order);

            return response()->json([
                'message' => 'OK',
                'status' => $status,
            ]);
        } catch (Throwable $e) {
            Log::error('Midtrans webhook failed', [
                'order_id' => $order->id,
                'error_type' => get_class($e),
            ]);

            return response()->json([
                'message' => 'Verification failed',
            ], 503);
        }
    }
}
