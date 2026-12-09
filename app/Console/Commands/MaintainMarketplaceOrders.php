<?php

namespace App\Console\Commands;

use App\Http\Controllers\CancellationController;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\Product;
use App\Models\User;
use App\Services\MarketplaceActivity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MaintainMarketplaceOrders extends Command
{
    protected $signature = 'marketplace:maintain-orders';
    protected $description = 'Periksa batas bayar, pesanan terkirim, notifikasi, dan mutasi saldo';

    public function handle(MarketplaceActivity $activity): int
    {
        $failed = false;
        Order::whereIn('status', ['belum_bayar', 'pending', 'dikirim'])
            ->orderBy('id')->chunkById(100, function ($orders) use (&$failed) {
                foreach ($orders as $order) {
                    try {
                        $queued = DB::transaction(function () use ($order) {
                            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                            if (in_array($locked->status, ['belum_bayar', 'pending'], true)
                                && !$locked->paid_at && $locked->paymentDeadline()->lte(now())) {
                                $payment = DB::table('midtrans_payments')->where('order_id', $locked->id)->lockForUpdate()->first();
                                if ($payment) {
                                    if (!$locked->midtrans_cancel_requested_at) {
                                        DB::table('orders')->where('id', $locked->id)->update([
                                            'midtrans_cancel_requested_at' => now(), 'cancellation_reason' => 'Batas pembayaran berakhir.',
                                        ]);
                                    }
                                    return true;
                                }
                                if ($locked->inventory_deducted) {
                                    foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                                        if (!$item->product_id || $item->quantity < 1) {
                                            throw new \RuntimeException('Item pemulihan stok tidak valid');
                                        }
                                        $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                                        $product->increment('stock', $item->quantity);
                                    }
                                }
                                $locked->update(['status' => 'dibatalkan', 'inventory_deducted' => false,
                                    'cancellation_reason' => 'Batas pembayaran berakhir.']);
                            }
                            if ($locked->status === 'dikirim' && $locked->paid_at && !$locked->refund_status && $locked->delivered_at
                                && $locked->delivered_at->lte(now()->subDays(config('marketplace.complaint_days')))
                                && !$locked->complaint()->whereIn('status', OrderComplaint::OPEN)->exists()) {
                                $locked->update(['status' => 'selesai', 'completed_at' => now()]);
                            }
                            return false;
                        }, 3);
                        if ($queued) {
                            app(CancellationController::class)->processQueuedCancellation($order);
                        }
                    } catch (\Throwable $e) {
                        $failed = true;
                        Log::warning('Marketplace order maintenance failed', ['order_id' => $order->id, 'error_type' => get_class($e)]);
                    }
                }
            });

        Order::orderBy('id')->chunkById(100, function ($orders) use ($activity) {
            foreach ($orders as $order) {
                $recipients = $order->items()->whereNotNull('seller_id')->pluck('seller_id')->push($order->user_id)->filter()->unique();
                foreach ($recipients as $userId) {
                    $path = (int) $userId === (int) $order->user_id ? '/pesanan-saya' : '/pesanan-masuk';
                    $activity->notify($userId, "order-{$order->id}-{$order->status}-{$order->refund_status}",
                        "Pesanan {$order->order_number}: {$order->status_info['label']}" . ($order->refund_status ? " · {$order->refund_status_label}" : ''), $path);
                }
                if ($order->status === 'dikirim' && !$order->delivered_at && $order->shipped_at
                    && $order->shipped_at->lte(now()->subDays(config('marketplace.delivery_followup_days')))) {
                    foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                        $activity->notify($adminId, "delivery-followup-{$order->id}",
                            "Periksa pengiriman {$order->order_number}. Belum ada bukti penerimaan.", "/admin/orders/{$order->id}");
                    }
                }
                if ($order->midtrans_cancel_requested_at && !$order->paid_at
                    && (int) $order->midtrans_cancel_attempts >= 5 && in_array($order->status, ['belum_bayar', 'pending'], true)) {
                    foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                        $activity->notify($adminId, "cancel-exhausted-{$order->id}",
                            "Pembatalan {$order->order_number} perlu diperiksa di Midtrans. Stok masih dicadangkan.", "/admin/orders/{$order->id}");
                    }
                }
            }
        });
        User::where('role', 'seller')->chunkById(100, function ($sellers) use ($activity) {
            foreach ($sellers as $seller) {
                $activity->reconcileSeller($seller);
            }
        });
        app(\App\Services\MarketplaceFollowup::class)->notify();
        $this->info('Pemeriksaan pesanan selesai.');
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
