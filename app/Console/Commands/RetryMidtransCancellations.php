<?php

namespace App\Console\Commands;

use App\Http\Controllers\CancellationController;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RetryMidtransCancellations extends Command
{
    protected $signature = 'midtrans:retry-cancellations';

    protected $description =
        'Mencoba ulang pembatalan pembayaran Midtrans secara otomatis';

    public function handle(): int
    {
        $this->info('Memulai retry pembatalan Midtrans...');

        // Ambil pesanan yang sudah meminta pembatalan,
        // masih belum dibayar, dan belum melebihi
        // batas maksimal lima percobaan.
        $orders = Order::query()
            ->whereNotNull('midtrans_cancel_requested_at')
            ->whereIn('status', [
                'belum_bayar',
                'pending',
            ])
            ->whereNull('paid_at')
            ->where('midtrans_cancel_attempts', '<', 5)
            ->where(function ($query) {
                $query
                    ->whereNull('midtrans_cancel_last_attempt_at')
                    ->orWhere(
                        'midtrans_cancel_last_attempt_at',
                        '<=',
                        now()->subMinutes(5)
                    );
            })
            ->orderBy('id')
            ->limit(20)
            ->get();

        $success = 0;
        $failed = 0;
        $skipped = 0;

        $controller = app(CancellationController::class);

        foreach ($orders as $order) {
            try {
                // Gunakan fungsi pembatalan yang sudah
                // tersedia di CancellationController.
                $result = $controller
                    ->processQueuedCancellation($order);

                $outcome = $result[0] ?? 'error';

                if ($outcome === 'success') {
                    $success++;

                    $this->info(
                        $order->order_number . ': berhasil dibatalkan'
                    );

                } elseif ($outcome === 'skip' || $outcome === 'paid') {
                    $skipped++;

                    $this->line(
                        $order->order_number . ($outcome === 'paid'
                            ? ': pembayaran sudah tercatat'
                            : ': dilewati')
                    );

                } else {
                    $failed++;

                    $this->warn(
                        $order->order_number . ': ' . $outcome
                    );

                    Log::warning(
                        'Midtrans cancellation retry unsuccessful',
                        [
                            'order_id' => $order->id,
                            'result' => $outcome,
                            'message' => $result[1] ?? '',
                        ]
                    );

                    $fresh = $order->fresh();

                    if (
                        $fresh &&
                        (int) $fresh->midtrans_cancel_attempts >= 5
                    ) {
                        Log::error(
                            'Midtrans cancellation requires manual review',
                            [
                                'order_id' => $order->id,
                                'order_number' => $order->order_number,
                            ]
                        );
                    }
                }

            } catch (Throwable $e) {
                $failed++;

                Log::error(
                    'Midtrans cancellation retry failed',
                    [
                        'order_id' => $order->id,
                        'error_type' => get_class($e),
                    ]
                );

                $this->error(
                    $order->order_number . ': error'
                );
            }
        }

        $this->info(
            "Selesai. Berhasil: {$success}, " .
            "Gagal: {$failed}, Dilewati: {$skipped}"
        );

        return $failed === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
