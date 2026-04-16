<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL does not support PostgreSQL extensions. Remove these for MySQL compatibility.

        // Users table (main authentication)
        Schema::create('users', function (Blueprint $table) {
                                                                                                            $table->timestamp('banned_at')->nullable(); // For seeder compatibility
                                                                                                $table->timestamp('suspended_at')->nullable(); // For seeder compatibility
                                                                                    $table->integer('verification_score')->default(0); // For seeder compatibility
                                                                        $table->string('timezone')->nullable(); // For seeder compatibility
                                                            $table->enum('gender', ['male', 'female', 'other'])->nullable(); // For seeder compatibility
                                                $table->date('date_of_birth')->nullable(); // For seeder compatibility
                                    $table->string('avatar')->nullable(); // For seeder compatibility
                        $table->text('bio')->nullable(); // For seeder compatibility
            $table->char('id', 36)->primary(); // UUID as CHAR(36) for MySQL
            $table->string('email')->unique();
            $table->string('phone')->unique()->nullable();
            $table->string('password');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('avatar_url')->nullable();
            $table->enum('role', ['customer', 'provider', 'driver', 'admin'])->default('customer');
            $table->enum('status', ['active', 'suspended', 'banned'])->default('active');
            $table->boolean('is_verified')->default(false); // Added for seeder compatibility
            $table->timestamp('verified_at')->nullable(); // Added for seeder compatibility
            $table->boolean('email_verified')->default(false);
            $table->boolean('phone_verified')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('language', 5)->default('en');
            $table->string('currency', 3)->default('LKR');
            $table->string('preferred_language', 5)->default('en'); // For seeder compatibility
            $table->string('preferred_currency', 3)->default('LKR'); // For seeder compatibility
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            $table->index('email');
            $table->index('phone');
            $table->index('role');
            $table->index('status');
        });

        // User profiles (extended information)
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->char('id', 36)->primary(); // UUID as CHAR(36)
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('nationality')->nullable();
            $table->string('passport_number')->nullable();
            $table->string('nic_number')->nullable(); // Sri Lanka National ID
            $table->text('bio')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->default('LK');
            $table->string('location')->nullable(); // Store as string for compatibility
            $table->timestamps();
            $table->index('user_id');
        });

        // KYC verifications
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->enum('document_type', ['passport', 'nic', 'driving_license'])->default('nic');
            $table->string('document_number');
            $table->string('document_front_url');
            $table->string('document_back_url')->nullable();
            $table->string('selfie_url');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->char('verified_by', 36)->nullable();
            $table->foreign('verified_by')->references('id')->on('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('status');
        });

        // OTP verifications
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('identifier'); // email or phone
            $table->string('code', 6);
            $table->enum('type', ['email', 'phone']);
            $table->enum('purpose', ['registration', 'login', 'password_reset', 'phone_verification']);
            $table->boolean('verified')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['identifier', 'code']);
            $table->index('expires_at');
        });

        // Wallets
        Schema::create('wallets', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('currency', 3)->default('LKR');
            $table->boolean('locked')->default(false);
            $table->timestamps();
            $table->unique('user_id');
        });

        // Wallet transactions
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('wallet_id', 36);
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->enum('type', [
                'deposit', 'withdrawal', 'payment', 'refund', 
                'cashback', 'commission', 'payout', 'bonus', 'penalty'
            ]);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('reference_type')->nullable(); // Booking, PropertySale, etc.
            $table->char('reference_id', 36)->nullable();
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index('wallet_id');
            $table->index('user_id');
            $table->index('type');
            $table->index(['reference_type', 'reference_id']);
        });

        // Pearl Points (loyalty program)
        Schema::create('pearl_points', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->integer('balance')->default(0);
            $table->integer('lifetime_earned')->default(0);
            $table->integer('lifetime_redeemed')->default(0);
            $table->enum('tier', ['bronze', 'silver', 'gold', 'platinum'])->default('bronze');
            $table->timestamps();
            $table->unique('user_id');
        });

        // Pearl Points transactions
        Schema::create('pearl_point_transactions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->enum('type', ['earned', 'redeemed', 'expired', 'bonus']);
            $table->integer('points');
            $table->integer('balance_before');
            $table->integer('balance_after');
            $table->string('reference_type')->nullable();
            $table->char('reference_id', 36)->nullable();
            $table->string('description');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index(['reference_type', 'reference_id']);
        });

        // Verticals (must be created before categories for FK)
        Schema::create('verticals', function (Blueprint $table) {
            $table->char('id', 36)->primary(); // UUID as CHAR(36) for MySQL
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0); // Use 'sort_order' for MySQL compatibility
            $table->timestamps();
            $table->softDeletes();
        });

        // Categories (for listings across all verticals)
        Schema::create('categories', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('vertical_id', 36)->nullable(); // For seeder compatibility
            $table->foreign('vertical_id')->references('id')->on('verticals')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('image_url')->nullable();
            $table->char('parent_id', 36)->nullable();
            $table->foreign('parent_id')->references('id')->on('categories')->nullOnDelete();
            $table->integer('sort_order')->default(0); // Use 'sort_order' for MySQL compatibility
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index('vertical_id');
            $table->index('parent_id');
            $table->unique(['vertical_id', 'slug']);
        });

        // Amenities (for stays, properties, etc.)
        Schema::create('amenities', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->enum('vertical', ['stays', 'properties', 'vehicles', 'experiences']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('vertical');
        });

        // Locations (cities, areas)
        Schema::create('locations', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['country', 'province', 'district', 'city', 'area']);
            $table->char('parent_id', 36)->nullable();
            $table->foreign('parent_id')->references('id')->on('locations')->nullOnDelete();
            $table->string('center')->nullable(); // Store as string for compatibility
            $table->text('bounds')->nullable(); // Store as text for compatibility
            $table->integer('listings_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('type');
            $table->index('parent_id');
        });
        // Removed PostgreSQL-specific spatial indexes
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('verticals');
        Schema::dropIfExists('pearl_point_transactions');
        Schema::dropIfExists('pearl_points');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('otp_verifications');
        Schema::dropIfExists('kyc_verifications');
        Schema::dropIfExists('user_profiles');
        Schema::dropIfExists('users');
    }
};
