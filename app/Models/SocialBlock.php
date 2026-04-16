<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialBlock extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'blocker_id',
        'blocked_id',
        'reason',
    ];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    // Business methods
    public static function block(User $blocker, User $blocked, ?string $reason = null): void
    {
        self::firstOrCreate(
            [
                'blocker_id' => $blocker->id,
                'blocked_id' => $blocked->id,
            ],
            [
                'reason' => $reason,
            ]
        );
    }

    public static function unblock(User $blocker, User $blocked): void
    {
        self::where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->delete();
    }

    public static function isBlocking(User $blocker, User $blocked): bool
    {
        return self::where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->exists();
    }
}
