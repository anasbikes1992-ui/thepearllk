<?php

namespace App\Jobs;

use App\Models\SocialStory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ExpiredStoriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Log::info('ExpiredStoriesJob started');

        // Hide expired stories (within last 24 hours)
        $recentlyExpired = SocialStory::query()
            ->where('expires_at', '<=', now())
            ->where('is_active', true)
            ->get();

        foreach ($recentlyExpired as $story) {
            $story->update(['is_active' => false]);
        }

        Log::info('Stories deactivated', ['count' => $recentlyExpired->count()]);

        // Permanently delete old expired stories (>30 days old)
        $oldExpired = SocialStory::query()
            ->where('is_active', false)
            ->where('expires_at', '<=', now()->subDays(30))
            ->get();

        foreach ($oldExpired as $story) {
            // Delete media files from storage
            if ($story->media_url) {
                Storage::disk('s3')->delete($story->media_url);
            }

            if ($story->thumbnail_url) {
                Storage::disk('s3')->delete($story->thumbnail_url);
            }

            $story->delete();
        }

        Log::info('Old stories deleted', ['count' => $oldExpired->count()]);
        Log::info('ExpiredStoriesJob completed');
    }
}
