<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\SellerVerification;
use App\Models\SellerWithdrawal;
use App\Models\User;

class MarketplaceFollowup
{
    public function queries(): array
    {
        $reviewDue = now()->subHours(config('marketplace.review_reminder_hours'));
        return [
            'orders' => Order::whereIn('status', ['dikemas', 'diproses'])->whereNotNull('paid_at')
                ->where('paid_at', '<=', now()->subHours(config('marketplace.seller_processing_hours')))->orderBy('paid_at'),
            'verifications' => SellerVerification::with('user')->where('status', 'pending')->where('created_at', '<=', $reviewDue)->orderBy('id'),
            'complaints' => OrderComplaint::with('order')->whereIn('status', OrderComplaint::OPEN)
                ->where('updated_at', '<=', $reviewDue)->orderBy('id'),
            'withdrawals' => SellerWithdrawal::with('seller')->where(function ($query) use ($reviewDue) {
                $query->where(function ($pending) use ($reviewDue) {
                    $pending->where('status', 'pending')->where('created_at', '<=', $reviewDue);
                })->orWhere(function ($processing) {
                    $processing->where('status', 'processing')
                        ->where('claimed_at', '<=', now()->subHours(config('marketplace.reassignment_hours')));
                });
            })->orderBy('id'),
        ];
    }

    public function notify(): void
    {
        $activity = app(MarketplaceActivity::class);
        $admins = User::where('role', 'admin')->pluck('id');
        foreach ($this->queries() as $kind => $query) {
            $query->chunk(100, function ($rows) use ($kind, $activity, $admins) {
                foreach ($rows as $row) {
                    $key = "overdue-$kind-{$row->id}-" . now()->format('Y-m-d');
                    $message = match ($kind) {
                        'orders' => "Pesanan {$row->order_number} sudah melewati batas pemrosesan.",
                        'verifications' => "Verifikasi penjual #{$row->id} menunggu keputusan.",
                        'complaints' => "Komplain #{$row->id} perlu tindak lanjut.",
                        'withdrawals' => "Pencairan #{$row->id} perlu tindak lanjut.",
                    };
                    foreach ($admins as $id) {
                        $activity->notify($id, $key, $message, '/admin/follow-up');
                    }
                    if ($kind === 'orders') {
                        foreach ($row->items()->whereNotNull('seller_id')->pluck('seller_id')->unique() as $id) {
                            $activity->notify($id, $key, $message, '/pesanan-masuk');
                        }
                    } elseif ($kind === 'complaints') {
                        $path = "/pesanan/{$row->order_id}/penyelesaian";
                        if ($row->status === 'return_required') {
                            $activity->notify($row->order->user_id, $key, 'Retur pesanan menunggu resi pengiriman Anda.', $path);
                        } elseif ($row->status === 'return_shipped') {
                            foreach ($row->order->items()->whereNotNull('seller_id')->pluck('seller_id')->unique() as $id) {
                                $activity->notify($id, $key, 'Periksa penerimaan barang retur.', $path);
                            }
                        }
                    }
                }
            });
        }
    }
}
