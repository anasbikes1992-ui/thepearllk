<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SmeProduct extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'sme_listing_id',
        'name',
        'slug',
        'description',
        'price',
        'discount_price',
        'photos',
        'stock_quantity',
        'is_in_stock',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'photos' => 'array',
        'stock_quantity' => 'integer',
        'is_in_stock' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function smeListing(): BelongsTo
    {
        return $this->belongsTo(SmeListing::class, 'sme_listing_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('is_in_stock', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    // Business methods
    public function getEffectivePrice(): float
    {
        return $this->discount_price ?? $this->price;
    }

    public function hasDiscount(): bool
    {
        return $this->discount_price !== null && $this->discount_price < $this->price;
    }

    public function updateStock(int $quantity): void
    {
        $this->stock_quantity += $quantity;
        $this->is_in_stock = $this->stock_quantity > 0;
        $this->save();
    }
}
