<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Dispute extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'disputable_id',
        'disputable_type',
        'dispute_number',
        'complainant_id',
        'respondent_id',
        'assigned_to',
        'subject',
        'description',
        'status',
        'priority',
        'resolved_at',
        'resolution',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function disputable(): MorphTo
    {
        return $this->morphTo();
    }

    public function complainant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'complainant_id');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DisputeMessage::class);
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    public function scopePriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    // Business methods
    public function assign(User $admin): void
    {
        $this->update([
            'assigned_to' => $admin->id,
            'status' => 'in_progress',
        ]);
    }

    public function resolve(string $resolution): void
    {
        $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolution' => $resolution,
        ]);
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }
}
