<?php

namespace App\Console\Commands;

use App\Http\Controllers\MidtransPaymentController;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncMidtransPayments extends Command
{
    protected $signature = 'midtrans:sync-pending';

    protected $description =
        'Sinkronisasi pembayaran Midtrans yang masih pending';

    public function handle(): int
    {
        $this->info('Memulai sinkronisasi Midtrans...');

        $orders = DB::table('midtrans_payments as mp')
            ->join('orders as o', 'o.id', '=', 'mp.order_id')
            ->where('mp.transaction_status', 'pending')
            ->whereIn('o.status', [
                'belum_bayar',
                'pending',
                'dibatalkan',
                'batal',
            ])
            ->whereNull('o.paid_at')
            ->select('o.id', 'o.order_number')
            ->orderBy('o.id')
            ->limit(50)
            ->get();

        $success = 0;
        $failed = 0;

        $controller = app(MidtransPaymentController::class);

        foreach ($orders as $row) {
            try {
                $order = Order::findOrFail($row->id);

                $status = $controller
                    ->synchronizeFromConsole($order);

                $this->line(
                    "{$order->order_number}: {$status}"
                );

                $success++;
            } catch (Throwable $e) {
                $failed++;

                Log::error('Midtrans scheduled sync failed', [
                    'order_id' => $row->id,
                    'error_type' => get_class($e),
                ]);

                $this->error(
                    "{$row->order_number}: gagal disinkronkan"
                );
            }
        }

        $this->info(
            "Selesai. Berhasil: {$success}, Gagal: {$failed}"
        );

        return $failed === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
