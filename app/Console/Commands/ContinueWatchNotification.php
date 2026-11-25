<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Entertainment\Models\ContinueWatch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ContinueWatchNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'continuewatch:notify';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send continue watching reminders to users';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $continue_watch_raw = setting('continue_watch');
        $days = intVal($continue_watch_raw);

        $expiryThreshold = Carbon::now()->subDays($days);
        $continuewatch_data = ContinueWatch::with(['entertainment', 'episode', 'video', 'user'])
            ->where('updated_at', '<=', $expiryThreshold)
            ->whereRaw('watched_time < total_watched_time')
            ->get();

        $today = Carbon::today();
        $notificationCount = 0;

        foreach ($continuewatch_data as $continuewatch) {
            $user = $continuewatch->user;
            if (!$user) {
                continue;
            }

            $entertainment = null;
            $contentType = 'movie';

            if ($continuewatch->entertainment_type == 'movie') {
                $entertainment = $continuewatch->entertainment;
                $contentType = 'movie';
            } else if ($continuewatch->entertainment_type == 'episode') {
                $entertainment = $continuewatch->episode;
                $contentType = 'episode';
            } else if ($continuewatch->entertainment_type == 'video') {
                $entertainment = $continuewatch->video;
                $contentType = 'video';
            } else if ($continuewatch->entertainment_type == 'tvshow') {
                $entertainment = $continuewatch->episode;
                $contentType = 'episode';
            }

            if (!$entertainment) {
                continue;
            }

            // Check duplicate using Cache to avoid heavy JSON DB queries in loop
            $cacheKey = "continue_watch_notification_sent_{$entertainment->id}_{$user->id}_" . $today->format('Y-m-d');

            if (Cache::has($cacheKey)) {
                continue;
            }

            // Set cache to prevent duplicate processing
            Cache::put($cacheKey, true, now()->endOfDay());

            try {
                sendNotification([
                    'notification_type' => 'continue_watch',
                    'id' => $entertainment->id ?? null,
                    'name' => $entertainment->name ?? null,
                    'content_type' => $contentType,
                    'posterimage' => $entertainment->poster_url ?? null,
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'release_date' => $entertainment->release_date ? Carbon::parse($entertainment->release_date)->format('Y-m-d') : null,
                    'description' => $entertainment->description ?? null,
                ]);

                $notificationCount++;
                $this->info("Queued continue watch notification for '{$entertainment->name}' to User ID: {$user->id}");
            } catch (\Exception $e) {
                $this->error("Failed to send notification for content {$entertainment->id}: " . $e->getMessage());
                continue;
            }
        }

        $this->info("Continue Watch notifications queued successfully. Total: {$notificationCount} notifications queued.");

        return 0;
    }
}
