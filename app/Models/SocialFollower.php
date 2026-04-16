<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialFollower extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'follower_id',
        'following_id',
        'follow_back',
    ];

    protected $casts = [
        'follow_back' => 'boolean',
    ];

    public function follower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    public function following(): BelongsTo
    {
        return $this->belongsTo(User::class, 'following_id');
    }

    // Business methods
    public static function follow(User $follower, User $following): void
    {
        $exists = self::where('follower_id', $follower->id)
            ->where('following_id', $following->id)
            ->exists();

        if (!$exists) {
            self::create([
                'follower_id' => $follower->id,
                'following_id' => $following->id,
            ]);

            // Check if this is a follow back
            $isFollowBack = self::where('follower_id', $following->id)
                ->where('following_id', $follower->id)
                ->exists();

            if ($isFollowBack) {
                self::where('follower_id', $follower->id)
                    ->where('following_id', $following->id)
                    ->update(['follow_back' => true]);

                self::where('follower_id', $following->id)
                    ->where('following_id', $follower->id)
                    ->update(['follow_back' => true]);
            }

            $follower->increment('following_count');
            $following->increment('followers_count');
        }
    }

    public static function unfollow(User $follower, User $following): void
    {
        $record = self::where('follower_id', $follower->id)
            ->where('following_id', $following->id)
            ->first();

        if ($record) {
            $record->delete();

            // Update follow_back status for the reverse relationship
            self::where('follower_id', $following->id)
                ->where('following_id', $follower->id)
                ->update(['follow_back' => false]);

            $follower->decrement('following_count');
            $following->decrement('followers_count');
        }
    }
}
