<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MidtransRefundProcessor;
use Illuminate\Console\Command;

class ProcessMidtransRefunds extends Command
{
    protected $signature = 'midtrans:process-refunds';

    protected $description = 'Ajukan atau periksa refund Midtrans untuk pesanan yang dibatalkan';

    public function handle(MidtransRefundProcessor $processor): int
    {
        $autoRefunds = filter_var(config('midtrans.auto_refunds'), FILTER_VALIDATE_BOOLEAN);

        $orders = Order::query()
            ->whereIn('status', ['dibatalkan', 'batal'])
            ->whereNotNull('paid_at')
            ->whereIn('payment_method', ['Transfer Bank', 'QRIS / E-Wallet'])
            ->whereIn('refund_status', MidtransRefundProcessor::ACTIVE_STATUSES)
            ->when(!$autoRefunds, fn ($query) => $query->whereNull('refund_payment_type'))
            ->where(function ($query) {
                $query->whereNull('refund_last_attempt_at')
                    ->orWhere('refund_last_attempt_at', '<=', now()->subMinutes(5));
            })
            ->orderBy('refund_last_attempt_at')
            ->orderBy('id')
            ->limit(20)
            ->get();

        foreach ($orders as $order) {
            $processor->process($order);
        }

        $this->info('Pengajuan refund yang diperiksa: ' . $orders->count());
        return self::SUCCESS;
    }
}
