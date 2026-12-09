<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('marketplace:maintain-orders')->everyMinute()->withoutOverlapping(10);
        // Sinkronisasi status pembayaran
        $schedule->call(function () {
            $result = Artisan::call('midtrans:sync-pending');

            Log::info('Midtrans payment scheduler executed', [
                'exit_code' => $result,
                'output' => Artisan::output(),
            ]);
        })
            ->name('midtrans-sync-pending')
            ->everyFiveMinutes()
            ->withoutOverlapping(10);

        // Retry pembatalan otomatis
        $schedule->call(function () {
            $result = Artisan::call('midtrans:retry-cancellations');

            Log::info('Midtrans cancellation scheduler executed', [
                'exit_code' => $result,
                'output' => Artisan::output(),
            ]);
        })
            ->name('midtrans-retry-cancellations')
            ->everyFiveMinutes()
            ->withoutOverlapping(10);

        $schedule->command('midtrans:process-refunds')
            ->everyFiveMinutes()
            ->withoutOverlapping(10);
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
