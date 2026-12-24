<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        if (config('app.demo_mode', false)) {
            $resetDays = max(1, (int) config('app.demo_reset_days', 1));
            $resetTime = (string) config('app.demo_reset_time', '00:00');

            if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $resetTime, $matches)) {
                $resetTime = '00:00';
                $hour = 0;
                $minute = 0;
            } else {
                $hour = (int) $matches[1];
                $minute = (int) $matches[2];
            }

            $event = $schedule->command('demo:reset --force')
                ->timezone(config('app.timezone', 'Asia/Jakarta'))
                ->withoutOverlapping()
                ->runInBackground();

            if ($resetDays === 1) {
                $event->dailyAt($resetTime);
            } else {
                $event->cron("{$minute} {$hour} */{$resetDays} * *");
            }
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
