<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'notification_type',
        'email_enabled',
        'push_enabled',
        'sms_enabled',
        'in_app_enabled',
    ];

    protected $casts = [
        'email_enabled' => 'boolean',
        'push_enabled' => 'boolean',
        'sms_enabled' => 'boolean',
        'in_app_enabled' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Business methods
    public function isEnabledFor(string $channel): bool
    {
        return match($channel) {
            'email' => $this->email_enabled,
            'push' => $this->push_enabled,
            'sms' => $this->sms_enabled,
            'in_app' => $this->in_app_enabled,
            default => false,
        };
    }

    public function enableAll(): void
    {
        $this->update([
            'email_enabled' => true,
            'push_enabled' => true,
            'sms_enabled' => true,
            'in_app_enabled' => true,
        ]);
    }

    public function disableAll(): void
    {
        $this->update([
            'email_enabled' => false,
            'push_enabled' => false,
            'sms_enabled' => false,
            'in_app_enabled' => false,
        ]);
    }
}
