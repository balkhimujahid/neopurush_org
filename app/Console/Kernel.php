<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        'Modules\Subscriptions\Console\Commands\CheckSubscription',
        \App\Console\Commands\OptimizeImages::class,
        \App\Console\Commands\ContinueWatchNotification::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
            \Artisan::call('rocketpay:billing');
        })->everyFiveMinutes();

        $schedule->call(function () {
            DB::table('debug_logs')
                ->where('created_at', '<', now()->subHour())
                ->delete();
        })->everyFiveMinutes();

        // Queue worker scheduled separately to run every 5 mins safely
        $schedule->command('queue:work --queue=notifications,default --tries=3 --stop-when-empty')
            ->everyFiveMinutes()
            ->withoutOverlapping();
	
      	$schedule->command('optimize:clear')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->description('Clear all caches every 5 minutes');
      
        $schedule->call(function () {
            Log::channel('cron')->info('Scheduler is running at: ' . now());
        })->everyMinute();

        $schedule->command('checkSubscriptions')->dailyAt('00:05');

        // Notification commands - run daily
        $schedule->command('subscriptions:notify')->dailyAt('09:00')->description('Send subscription expiry reminders');
        $schedule->command('reminder:notify')->dailyAt('10:00')->description('Send upcoming content reminders');
        $schedule->command('continuewatch:notify')->dailyAt('11:00')->description('Send continue watching reminders');

        $schedule->call(function () {
            \App\Models\Device::whereNotNull('session_id')
                ->where('last_activity', '<', now()->subMinutes(config('session.lifetime')))
                ->delete();
        })->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
