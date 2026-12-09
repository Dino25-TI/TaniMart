<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MidtransRefundProcessor
{
    public const ACTIVE_STATUSES = ['pending', 'processing'];
    public const MAX_ATTEMPTS = 288;
    private const PAYMENT_TYPES = ['qris', 'gopay', 'shopeepay', 'dana', 'ovo'];

    public function process(Order $order): void
    {
        $autoRefunds = filter_var(config('midtrans.auto_refunds'), FILTER_VALIDATE_BOOLEAN);

        $claimed = DB::transaction(function () use ($order, $autoRefunds) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (!$this->isEligible($locked)
                || !in_array($locked->refund_status, self::ACTIVE_STATUSES, true)
                || (!$autoRefunds && $locked->refund_payment_type !== null)
                || ($locked->refund_last_attempt_at && $locked->refund_last_attempt_at->gt(now()->subMinutes(5)))) {
                return null;
            }

            if ($locked->refund_attempts >= self::MAX_ATTEMPTS) {
                $locked->update(['refund_status' => 'manual_review', 'refund_note' => 'Batas pemeriksaan otomatis tercapai. Cek transaksi di Midtrans.']);
                return null;
            }

            $locked->update([
                'refund_attempts' => $locked->refund_attempts + 1,
                'refund_last_attempt_at' => now(),
            ]);

            return $locked;
        }, 3);

        if (!$claimed) {
            return;
        }

        $payment = DB::table('midtrans_payments')->where('order_id', $claimed->id)
            ->first(['gateway_transaction_id', 'paid_at']);
        $serverKey = config('midtrans.server_key');

        if (!$payment?->paid_at || !$serverKey || $claimed->total < 1 || $claimed->total > 2147483647) {
            $this->record($claimed, 'manual_review', 'Data transaksi atau konfigurasi refund perlu diperiksa.');
            return;
        }

        $production = filter_var(config('midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
        $base = $production ? 'https://api.midtrans.com/v2/' : 'https://api.sandbox.midtrans.com/v2/';
        $url = $base . rawurlencode($claimed->order_number);
        $api = Http::withBasicAuth($serverKey, '')->acceptJson()->timeout(10)->withoutRedirecting();

        try {
            $response = $api->get($url . '/status');
            $data = $response->json();
            if (!$response->successful() || !is_array($data)) {
                $this->record($claimed, $claimed->refund_status, 'Status Midtrans belum dapat diperiksa.');
                return;
            }

            if (!$this->matchesOrder($claimed, $data)
                || ($payment->gateway_transaction_id && $payment->gateway_transaction_id !== ($data['transaction_id'] ?? null))) {
                $this->record($claimed, 'manual_review', 'Identitas atau nominal transaksi Midtrans berbeda.');
                return;
            }

            $status = $data['transaction_status'] ?? null;
            if ($status === 'refund') {
                if ($this->matchingRefund($claimed, $data) === null) {
                    $this->record($claimed, 'manual_review', 'Refund di Midtrans memerlukan pencocokan referensi.');
                    return;
                }

                DB::transaction(function () use ($claimed, $data) {
                    $locked = Order::whereKey($claimed->id)->lockForUpdate()->firstOrFail();
                    $this->confirmFromGateway($locked, $data);
                }, 3);
                return;
            }

            $paymentType = $data['payment_type'] ?? null;
            if ($status === 'settlement' && in_array($paymentType, ['bank_transfer', 'echannel'], true)) {
                $this->record($claimed, 'manual_review', 'Kanal pembayaran perlu pengembalian dana melalui transfer admin.', $paymentType);
                return;
            }

            if ($status !== 'settlement' || !in_array($paymentType, self::PAYMENT_TYPES, true)) {
                $this->record($claimed, 'manual_review', 'Status atau kanal pembayaran perlu diperiksa di Midtrans.');
                return;
            }

            if (!$autoRefunds) {
                $this->record($claimed, $claimed->refund_status, 'Refund otomatis belum diaktifkan.', $paymentType);
                return;
            }

            if ($claimed->refund_submitted_at
                || !$this->record($claimed, 'processing', 'Menunggu konfirmasi pengembalian dana dari Midtrans.', $paymentType)) {
                return;
            }

            $request = $api->post($url . '/refund', [
                'refund_key' => $this->reference($claimed),
                'amount' => (int) $claimed->total,
                'reason' => 'Pembatalan pesanan TaniMart',
            ]);
            if ($request->successful() && (string) $request->json('status_code') === '200') {
                Order::whereKey($claimed->id)->where('refund_attempts', $claimed->refund_attempts)
                    ->where('refund_status', 'processing')->update(['refund_submitted_at' => now()]);
            } else {
                Log::warning('Midtrans refund request requires reconciliation', [
                    'order_id' => $claimed->id,
                    'http_status' => $request->status(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Midtrans refund attempt interrupted', [
                'order_id' => $claimed->id,
                'error_type' => get_class($e),
            ]);
        }
    }

    public function confirmFromGateway(Order $locked, array $data): void
    {
        if (!$this->isEligible($locked) || $locked->refund_attempts < 1
            || !in_array($locked->refund_status, [...self::ACTIVE_STATUSES, 'manual_review'], true)
            || !in_array($data['payment_type'] ?? $locked->refund_payment_type, self::PAYMENT_TYPES, true)
            || ($data['transaction_status'] ?? null) !== 'refund' || !$this->matchesOrder($locked, $data)) {
            return;
        }

        $refund = $this->matchingRefund($locked, $data);
        if (!$refund || !is_string($refund['bank_confirmed_at'] ?? null) || trim($refund['bank_confirmed_at']) === '') {
            return;
        }

        $locked->update([
            'refund_status' => 'completed',
            'refund_completed_at' => now(),
            'refund_reference' => $this->reference($locked),
            'refund_note' => 'Pengembalian dana telah dikonfirmasi Midtrans.',
        ]);
    }

    private function isEligible(Order $order): bool
    {
        return in_array($order->status, ['dibatalkan', 'batal'], true)
            && $order->paid_at !== null && in_array($order->payment_method, ['Transfer Bank', 'QRIS / E-Wallet'], true);
    }

    private function matchesOrder(Order $order, array $data): bool
    {
        return ($data['order_id'] ?? null) === $order->order_number
            && ($data['currency'] ?? 'IDR') === 'IDR'
            && $this->matchesAmount($data['gross_amount'] ?? null, $order);
    }

    private function matchesAmount(mixed $amount, Order $order): bool
    {
        return (is_string($amount) || is_int($amount))
            && preg_match('/^([0-9]+)(?:\.0{1,2})?$/D', (string) $amount, $matches)
            && ltrim($matches[1], '0') === (string) (int) $order->total;
    }

    private function matchingRefund(Order $order, array $data): ?array
    {
        $refunds = $data['refunds'] ?? [];
        if (!is_array($refunds)) {
            return null;
        }

        foreach ($refunds as $refund) {
            if (is_array($refund) && ($refund['refund_key'] ?? null) === $this->reference($order)
                && $this->matchesAmount($refund['refund_amount'] ?? null, $order)) {
                return $refund;
            }
        }

        return null;
    }

    private function reference(Order $order): string
    {
        return 'tm-' . substr(hash('sha256', $order->order_number), 0, 32);
    }

    private function record(Order $claim, string $status, string $note, ?string $paymentType = null): bool
    {
        $attributes = ['refund_status' => $status, 'refund_note' => $note];
        if ($paymentType !== null) {
            $attributes['refund_payment_type'] = $paymentType;
        }

        return DB::transaction(function () use ($claim, $attributes) {
            $locked = Order::whereKey($claim->id)->where('refund_attempts', $claim->refund_attempts)
                ->whereIn('refund_status', self::ACTIVE_STATUSES)->lockForUpdate()->first();
            if (!$locked) {
                return false;
            }
            $locked->update($attributes);
            return true;
        }, 3);
    }
}
