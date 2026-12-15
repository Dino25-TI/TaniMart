<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\SellerVerification;
use App\Models\SellerWithdrawal;
use Illuminate\Support\Facades\DB;

class AdminTaskCounts
{
    public function forAdmin(int $userId): array
    {
        $followup = 0;
        foreach (app(MarketplaceFollowup::class)->queries() as $query) {
            $followup += $query->count();
        }
        return [
            'follow-up' => $followup,
            'complaints' => OrderComplaint::whereIn('status', OrderComplaint::OPEN)->count(),
            'notices' => DB::table('marketplace_notices')->where('user_id', $userId)->where('scope', 'admin')->whereNull('read_at')->count(),
            'withdrawals' => SellerWithdrawal::whereIn('status', ['pending', 'processing'])->count(),
            'orders' => Order::whereIn('status', ['pending', 'belum_bayar', 'dikemas', 'diproses', 'dikirim'])->count(),
            'refunds' => Order::whereIn('status', ['dibatalkan', 'batal'])->whereNotNull('paid_at')
                ->whereIn('refund_status', ['pending', 'processing', 'manual_review'])->count(),
            'verifications' => SellerVerification::where('status', 'pending')->count(),
        ];
    }
}
