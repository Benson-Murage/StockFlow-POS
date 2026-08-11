<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Daily database backup at 2:00 AM
        $schedule->command('backup:database')->dailyAt('02:00');

        // Clean up old backup files (keep last 30 days)
        $schedule->command('backup:cleanup')->dailyAt('03:00');

        // Process scheduled reports every minute
        $schedule->command('reports:process-scheduled')->everyMinute()->withoutOverlapping();

        // Process queued jobs every minute
        $schedule->command('queue:work --sleep=3 --tries=3 --max-time=3600')
            ->everyMinute()
            ->withoutOverlapping();

        // Expire temporary permission requests every minute
        $schedule->command('permissions:expire')->everyMinute()->withoutOverlapping();

        // Weekly file backup (media, uploads, previous backups)
        $schedule->command('backup:files')->weeklyOn(1, '02:30');
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
