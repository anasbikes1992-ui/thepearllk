<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialStory extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'media_url',
        'media_type',
        'caption',
        'viewer_count',
        'expires_at',
    ];

    protected $casts = [
        'viewer_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(SocialStoryView::class, 'story_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    // Business methods
    public function isViewedBy(User $user): bool
    {
        return $this->views()->where('user_id', $user->id)->exists();
    }

    public function recordView(User $user): void
    {
        if (!$this->isViewedBy($user)) {
            $this->views()->create([
                'user_id' => $user->id,
                'viewed_at' => now(),
            ]);
            
            $this->increment('viewer_count');
        }
    }

    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }
}
