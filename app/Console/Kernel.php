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
        // Monthly billing for Vehicle subscriptions (LKR 9,500)
        // Runs on the first day of every month at 00:00
        $schedule->job(new \App\Jobs\MonthlyBillingJob('vehicle'))
                 ->monthlyOn(1, '00:00')
                 ->timezone('Asia/Colombo');

        // Monthly billing for Experience providers (LKR 29,500)
        $schedule->job(new \App\Jobs\MonthlyBillingJob('experience'))
                 ->monthlyOn(1, '00:00')
                 ->timezone('Asia/Colombo');

        // Monthly billing for SME premium (LKR 6,500)
        $schedule->job(new \App\Jobs\MonthlyBillingJob('sme_premium'))
                 ->monthlyOn(1, '00:00')
                 ->timezone('Asia/Colombo');

        // Monthly billing for Social premium (LKR 3,300)
        $schedule->job(new \App\Jobs\MonthlyBillingJob('social_premium'))
                 ->monthlyOn(1, '00:00')
                 ->timezone('Asia/Colombo');

        // Auto-renew subscriptions daily at 01:00
        $schedule->job(new \App\Jobs\SubscriptionRenewalJob)
                 ->dailyAt('01:00')
                 ->timezone('Asia/Colombo');

        // Retry failed subscription payments every 6 hours
        $schedule->job(new \App\Jobs\SubscriptionRetryJob)
                 ->everySixHours()
                 ->timezone('Asia/Colombo');

        // Clean up expired sessions daily at 03:00
        $schedule->job(new \App\Jobs\SessionCleanupJob)
                 ->dailyAt('03:00')
                 ->timezone('Asia/Colombo');

        // Delete expired social stories (24h old) every hour
        $schedule->job(new \App\Jobs\ExpiredStoriesJob)
                 ->hourly()
                 ->timezone('Asia/Colombo');

        // Backup database daily at 04:00
        $schedule->command('backup:run')
                 ->dailyAt('04:00')
                 ->timezone('Asia/Colombo');

        // Clean old activity logs (older than 90 days) weekly
        $schedule->command('activitylog:clean --days=90')
                 ->weekly()
                 ->saturdays()
                 ->at('05:00')
                 ->timezone('Asia/Colombo');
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
