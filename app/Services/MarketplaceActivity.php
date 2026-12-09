<?php

namespace App\Services;

use App\Models\User;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class MarketplaceActivity
{
    public function orderStatus(Order $order): void
    {
        $recipients = $order->items()->whereNotNull('seller_id')->pluck('seller_id')->push($order->user_id)->filter()->unique();
        foreach ($recipients as $userId) {
            $path = (int) $userId === (int) $order->user_id ? '/pesanan-saya' : '/pesanan-masuk';
            $this->notify($userId, "order-{$order->id}-{$order->status}-{$order->refund_status}",
                "Pesanan {$order->order_number}: {$order->status_info['label']}" . ($order->refund_status ? ' · ' . $order->refund_status_label : ''), $path);
        }
    }

    public function notify(int $userId, string $key, string $message, string $path, ?string $scope = null): void
    {
        DB::table('marketplace_notices')->insertOrIgnore([
            'user_id' => $userId, 'event_key' => $key, 'message' => $message,
            'scope' => $scope ?? (str_starts_with($path, '/admin/') ? 'admin' : 'marketplace'),
            'path' => $path, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function audit(string $subject, int $id, string $action, ?string $note = null): void
    {
        DB::table('marketplace_audit_entries')->insert([
            'actor_id' => auth()->id(), 'subject' => $subject, 'subject_id' => $id,
            'action' => $action, 'note' => $note, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function reconcileSeller(User $seller): void
    {
        DB::transaction(function () use ($seller) {
            $locked = User::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $service = app(SellerBalance::class);
            $sandbox = $service->isSandbox();
            $balance = $service->forSeller($locked);
            if ($balance['shortfall'] > 0) {
                foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                    $this->notify($adminId, "seller-{$locked->id}-shortfall-" . (int) $sandbox . '-' . $balance['shortfall'],
                        "Saldo penjual #{$locked->id} perlu ditinjau sebelum pencairan. Ada perubahan transaksi atau refund.", '/admin/withdrawals');
                }
            }
            $sales = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
                ->join('midtrans_payments as p', 'p.order_id', '=', 'o.id')
                ->where('i.seller_id', $locked->id)->where('p.is_production', !$sandbox)
                ->select('o.id', 'o.order_number', 'o.status', 'o.refund_status', 'o.paid_at',
                    'p.paid_at as gateway_paid_at', 'p.transaction_status', 'o.payment_method')
                ->selectRaw('SUM(i.subtotal) as amount')->groupBy('o.id', 'o.order_number', 'o.status', 'o.refund_status',
                    'o.paid_at', 'p.paid_at', 'p.transaction_status', 'o.payment_method')->get();
            foreach ($sales as $sale) {
                $valid = $sale->paid_at && $sale->gateway_paid_at && !$sale->refund_status
                    && in_array($sale->transaction_status, ['settlement', 'capture'], true)
                    && in_array($sale->payment_method, ['Transfer Bank', 'QRIS / E-Wallet'], true);
                $openComplaint = DB::table('order_complaints')->where('order_id', $sale->id)
                    ->whereIn('status', \App\Models\OrderComplaint::OPEN)->exists();
                $held = $valid && in_array($sale->status, ['dikemas', 'diproses', 'dikirim'], true) ? (int) $sale->amount : 0;
                $available = $valid && $sale->status === 'selesai' && !$openComplaint ? (int) $sale->amount : 0;
                $this->entry($locked->id, $sandbox, 'order-' . $sale->id,
                    "Pesanan {$sale->order_number} · {$sale->status}", $held, $available, 0);
            }
            foreach (\App\Models\SellerWithdrawal::where('seller_id', $locked->id)->where('is_sandbox', $sandbox)->get() as $withdrawal) {
                $reserved = in_array($withdrawal->status, ['pending', 'processing'], true);
                $debit = $reserved || $withdrawal->status === 'completed' ? $withdrawal->amount : 0;
                $this->entry($locked->id, $sandbox, 'withdrawal-' . $withdrawal->id,
                    "Pencairan #{$withdrawal->id} · {$withdrawal->status_label}", 0, -$debit, $reserved ? $withdrawal->amount : 0);
            }
        }, 3);
    }

    private function entry(int $sellerId, bool $sandbox, string $subject, string $description, int $held, int $available, int $pending): void
    {
        $totals = DB::table('seller_balance_entries')->where('seller_id', $sellerId)->where('is_sandbox', $sandbox)
            ->where('event_key', 'like', $subject . ':%')
            ->selectRaw('COALESCE(SUM(held_delta),0) as held, COALESCE(SUM(available_delta),0) as available, COALESCE(SUM(pending_delta),0) as pending')
            ->first();
        $deltas = ['held_delta' => $held - (int) $totals->held,
            'available_delta' => $available - (int) $totals->available, 'pending_delta' => $pending - (int) $totals->pending];
        if (array_filter($deltas)) {
            DB::table('seller_balance_entries')->insert($deltas + [
                'seller_id' => $sellerId, 'is_sandbox' => $sandbox,
                'event_key' => $subject . ':' . \Illuminate\Support\Str::uuid(), 'description' => $description,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }}
