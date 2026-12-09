<?php

namespace App\Services;

use App\Models\SellerWithdrawal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SellerBalance
{
    public function isSandbox(): bool
    {
        return !filter_var(config('midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
    }

    public function forSeller(User $seller): array
    {
        $items = DB::table('order_items as i')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->join('midtrans_payments as p', 'p.order_id', '=', 'o.id')
            ->where('i.seller_id', $seller->id)
            ->where('p.is_production', !$this->isSandbox())
            ->whereNotNull('o.paid_at')->whereNotNull('p.paid_at')
            ->whereIn('o.payment_method', ['Transfer Bank', 'QRIS / E-Wallet'])
            ->whereIn('p.transaction_status', ['settlement', 'capture'])
            ->whereNull('o.refund_status');
        $earnedQuery = clone $items;
        $earnedQuery->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('order_complaints as c')->whereColumn('c.order_id', 'o.id')
                ->whereIn('c.status', \App\Models\OrderComplaint::OPEN);
        });

        $earned = (int) $earnedQuery->where('o.status', 'selesai')->sum('i.subtotal');
        $held = (int) (clone $items)->whereIn('o.status', ['dikemas', 'diproses', 'dikirim'])->sum('i.subtotal');
        $withdrawals = SellerWithdrawal::where('seller_id', $seller->id)->where('is_sandbox', $this->isSandbox());
        $pending = (int) (clone $withdrawals)->whereIn('status', ['pending', 'processing'])->sum('amount');
        $paid = (int) (clone $withdrawals)->where('status', 'completed')->sum('amount');

        return ['held' => $held, 'available' => max(0, $earned - $pending - $paid),
            'pending' => $pending, 'paid' => $paid, 'shortfall' => max(0, $pending + $paid - $earned)];
    }
}
