<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSession extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'device_id',
        'device_type',
        'device_name',
        'platform',
        'app_version',
        'fcm_token',
        'ip_address',
        'user_agent',
        'last_active_at',
        'expires_at',
    ];

    protected $casts = [
        'last_active_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function scopeDevice($query, string $deviceType)
    {
        return $query->where('device_type', $deviceType);
    }

    // Business methods
    public function updateActivity(): void
    {
        $this->update(['last_active_at' => now()]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    public function extend(int $days = 30): void
    {
        $this->update(['expires_at' => now()->addDays($days)]);
    }
}
