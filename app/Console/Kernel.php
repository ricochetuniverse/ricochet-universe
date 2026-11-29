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
        // $schedule->command('inspire')->hourly();

        $healthcheck_model_prune = (string) config('ricochet.healthchecks.model_prune');

        $schedule->command('cache:prune-stale-tags')->hourly();
        $schedule->command('model:prune', [
            '--path' => 'app',
        ])->daily()->pingOnSuccessIf($healthcheck_model_prune !== '', $healthcheck_model_prune);

        $schedule->command('ricochet:cache-catalog')->hourly();
        $schedule->command('ricochet-cron:calculate-similar-levels')->daily();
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
