<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTicketType extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_listing_id',
        'name',
        'description',
        'price',
        'quantity',
        'quantity_available',
        'sale_starts_at',
        'sale_ends_at',
        'section',
        'seat_map',
        'min_purchase',
        'max_purchase',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'quantity_available' => 'integer',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'seat_map' => 'array',
        'min_purchase' => 'integer',
        'max_purchase' => 'integer',
        'is_active' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(EventListing::class, 'event_listing_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where('quantity_available', '>', 0)
            ->where('sale_starts_at', '<=', now())
            ->where('sale_ends_at', '>=', now());
    }

    // Business methods
    public function isAvailable(int $quantity = 1): bool
    {
        return $this->is_active 
            && $this->quantity_available >= $quantity
            && $this->sale_starts_at <= now()
            && $this->sale_ends_at >= now();
    }

    public function reserveTickets(int $quantity): bool
    {
        if (!$this->isAvailable($quantity)) {
            return false;
        }

        $this->decrement('quantity_available', $quantity);
        return true;
    }

    public function releaseTickets(int $quantity): void
    {
        $this->increment('quantity_available', $quantity);
    }
}
