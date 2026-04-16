<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'language',
        'currency',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function pearlPoints(): HasOne
    {
        return $this->hasOne(PearlPoint::class);
    }

    public function kycVerifications(): HasMany
    {
        return $this->hasMany(KycVerification::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    // Compatibility relationships for marketplace controllers
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    // Stays relationships
    public function staysListings(): HasMany
    {
        return $this->hasMany(StaysListing::class, 'host_id');
    }

    public function staysBookings(): HasMany
    {
        return $this->hasMany(StaysBooking::class, 'guest_id');
    }

    // Vehicles relationships
    public function vehicleListings(): HasMany
    {
        return $this->hasMany(VehicleListing::class, 'owner_id');
    }

    public function vehicleBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'renter_id');
    }

    // Taxi relationships
    public function taxiDriver(): HasOne
    {
        return $this->hasOne(TaxiDriver::class);
    }

    public function taxiRides(): HasMany
    {
        return $this->hasMany(TaxiRide::class, 'customer_id');
    }

    // Events relationships
    public function eventListings(): HasMany
    {
        return $this->hasMany(EventListing::class, 'organizer_id');
    }

    public function eventTickets(): HasMany
    {
        return $this->hasMany(EventTicket::class, 'customer_id');
    }

    // Properties relationships
    public function propertyListings(): HasMany
    {
        return $this->hasMany(PropertyListing::class, 'seller_id');
    }

    public function propertySales(): HasMany
    {
        return $this->hasMany(PropertySale::class, 'buyer_id');
    }

    // Social relationships
    public function socialPosts(): HasMany
    {
        return $this->hasMany(SocialPost::class);
    }

    public function followers(): HasMany
    {
        return $this->hasMany(SocialFollower::class, 'following_id');
    }

    public function following(): HasMany
    {
        return $this->hasMany(SocialFollower::class, 'follower_id');
    }

    // SME relationships
    public function smeListings(): HasMany
    {
        return $this->hasMany(SmeListing::class, 'owner_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    public function scopeRole($query, $role)
    {
        return $query->where('role', $role);
    }

    // Accessors
    public function getIsVerifiedAttribute(): bool
    {
        return !is_null($this->email_verified_at) || !is_null($this->phone_verified_at);
    }

    public function getIsKycVerifiedAttribute(): bool
    {
        return $this->kycVerifications()->where('status', 'approved')->exists();
    }

    // Compatibility accessor/mutator for legacy and newer code paths.
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')),
            set: function (string $value): array {
                $parts = preg_split('/\s+/', trim($value)) ?: [''];
                return [
                    'first_name' => $parts[0] ?? '',
                    'last_name' => count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '',
                ];
            }
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isProvider(): bool
    {
        return $this->role === 'provider';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }
}
