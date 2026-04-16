<?php

namespace App\Jobs;

use App\Models\UserSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SessionCleanupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Log::info('SessionCleanupJob started');

        $deletedCount = UserSession::query()
            ->where('expires_at', '<=', now())
            ->delete();

        Log::info('SessionCleanupJob completed', [
            'deleted_sessions' => $deletedCount,
        ]);
    }
}
