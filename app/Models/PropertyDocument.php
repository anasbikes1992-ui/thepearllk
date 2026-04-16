<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyDocument extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'property_listing_id',
        'document_type',
        'document_url',
        'verified',
        'verified_at',
        'verified_by',
        'notes',
    ];

    protected $casts = [
        'verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(PropertyListing::class, 'property_listing_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('verified', true);
    }

    public function scopeDocumentType($query, string $type)
    {
        return $query->where('document_type', $type);
    }

    // Business methods
    public function verify(User $verifier, string $notes = null): void
    {
        $this->update([
            'verified' => true,
            'verified_at' => now(),
            'verified_by' => $verifier->id,
            'notes' => $notes,
        ]);
    }
}
