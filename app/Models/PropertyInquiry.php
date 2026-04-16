<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyInquiry extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'property_listing_id',
        'user_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
        'replied_at',
        'reply_message',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(PropertyListing::class, 'property_listing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeReplied($query)
    {
        return $query->where('status', 'replied');
    }

    // Business methods
    public function reply(string $message): void
    {
        $this->update([
            'status' => 'replied',
            'replied_at' => now(),
            'reply_message' => $message,
        ]);
    }

    public function markAsConverted(): void
    {
        $this->update([
            'status' => 'converted',
        ]);
    }
}
