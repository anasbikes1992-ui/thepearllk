<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExperienceProvider extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'business_name',
        'description',
        'languages_spoken',
        'license_number',
        'license_photo_url',
        'monthly_fee',
        'subscription_status',
        'subscription_paid_until',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'languages_spoken' => 'array',
        'monthly_fee' => 'decimal:2',
        'subscription_paid_until' => 'date',
        'verified_at' => 'datetime',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
        'completed_bookings' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(ExperienceListing::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSubscriptionActive($query)
    {
        return $query->where('subscription_status', 'active')
            ->where('subscription_paid_until', '>=', now()->toDateString());
    }

    // Business methods
    public function needsSubscriptionRenewal(): bool
    {
        return $this->subscription_status !== 'active' 
            || !$this->subscription_paid_until 
            || $this->subscription_paid_until < now()->toDateString();
    }

    public function verify(User $verifier): void
    {
        $this->update([
            'status' => 'active',
            'verified_at' => now(),
            'verified_by' => $verifier->id,
        ]);
    }
}
