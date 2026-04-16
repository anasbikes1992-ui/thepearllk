<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialConversation extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user1_id',
        'user2_id',
        'last_message_at',
        'is_premium',
        'premium_unlocked_by',
        'premium_unlocked_at',
        'unread_count_user1',
        'unread_count_user2',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'is_premium' => 'boolean',
        'premium_unlocked_at' => 'datetime',
        'unread_count_user1' => 'integer',
        'unread_count_user2' => 'integer',
    ];

    public function user1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user1_id');
    }

    public function user2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user2_id');
    }

    public function unlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'premium_unlocked_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SocialMessage::class, 'conversation_id');
    }

    // Business methods
    public function unlockPremium(User $user): bool
    {
        if ($this->is_premium && !$this->premium_unlocked_at) {
            // Charge premium unlock fee (LKR 3,300)
            $wallet = $user->wallet;
            if ($wallet && $wallet->balance >= 3300) {
                $wallet->debit(3300, 'premium_conversation', 'Premium conversation unlock');
                
                $this->update([
                    'premium_unlocked_by' => $user->id,
                    'premium_unlocked_at' => now(),
                ]);
                
                return true;
            }
        }
        
        return false;
    }

    public function isUnlockedFor(User $user): bool
    {
        return !$this->is_premium || ($this->premium_unlocked_by === $user->id);
    }

    public function markAsRead(User $user): void
    {
        if ($user->id === $this->user1_id) {
            $this->update(['unread_count_user1' => 0]);
        } elseif ($user->id === $this->user2_id) {
            $this->update(['unread_count_user2' => 0]);
        }
    }
}
