<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Coupons/promo codes
        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('code')->unique();
            $table->text('description')->nullable();
            
            $table->enum('discount_type', ['percentage', 'fixed', 'cashback'])->default('percentage');
            $table->decimal('discount_value', 10, 2);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->decimal('min_purchase', 10, 2)->nullable();
            
            // Applicability
            $table->json('applicable_verticals')->nullable(); // ['stays', 'vehicles', etc.]
            $table->json('applicable_categories')->nullable();
            
            // Usage limits
            $table->integer('max_uses')->nullable();
            $table->integer('max_uses_per_user')->nullable();
            $table->integer('times_used')->default(0);
            
            // Validity
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            $table->index('code');
            $table->index(['is_active', 'starts_at', 'expires_at']);
        });

        // Coupon usage tracking
        Schema::create('coupon_usage', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('usable_type'); // Booking, Purchase, etc.
            $table->uuid('usable_id');
            
            $table->decimal('discount_amount', 10, 2);
            $table->decimal('original_amount', 10, 2);
            $table->decimal('final_amount', 10, 2);
            
            $table->timestamps();
            
            $table->index('coupon_id');
            $table->index('user_id');
            $table->index(['usable_type', 'usable_id']);
        });

        // Referral program
        Schema::create('referrals', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('referred_id')->constrained('users')->cascadeOnDelete();
            
            $table->string('referral_code');
            $table->enum('status', ['pending', 'completed', 'expired'])->default('pending');
            
            // Rewards
            $table->decimal('referrer_reward', 10, 2)->default(0);
            $table->decimal('referred_reward', 10, 2)->default(0);
            $table->timestamp('reward_credited_at')->nullable();
            
            $table->timestamps();
            
            $table->index('referrer_id');
            $table->index('referred_id');
            $table->index('referral_code');
        });

        // Wishlists/favorites
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('favoritable_type');
            $table->uuid('favoritable_id');
            
            $table->timestamps();
            
            $table->unique(['user_id', 'favoritable_type', 'favoritable_id']);
            $table->index('user_id');
            $table->index(['favoritable_type', 'favoritable_id']);
        });

        // User sessions (device tracking)
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('device_id')->unique();
            $table->enum('device_type', ['web', 'ios', 'android', 'other'])->default('web');
            $table->string('device_name')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('fcm_token')->nullable(); // For push notifications
            
            $table->timestamp('last_active_at');
            $table->timestamp('expires_at')->nullable();
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('device_id');
        });

        // Activity log (admin audit trail)
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            
            $table->string('log_name')->nullable();
            $table->text('description');
            
            $table->string('subject_type')->nullable();
            $table->uuid('subject_id')->nullable();
            
            $table->string('causer_type')->nullable();
            $table->uuid('causer_id')->nullable();
            
            $table->json('properties')->nullable();
            $table->string('event')->nullable();
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index(['subject_type', 'subject_id']);
            $table->index('log_name');
        });

        // Reports (user-generated reports)
        Schema::create('reports', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('reporter_id')->constrained('users')->cascadeOnDelete();
            
            $table->string('reportable_type');
            $table->uuid('reportable_id');
            
            $table->enum('reason', [
                'spam', 'inappropriate', 'scam', 'harassment', 
                'copyright', 'false_info', 'other'
            ]);
            $table->text('description')->nullable();
            $table->json('evidence')->nullable();
            
            $table->enum('status', ['pending', 'reviewing', 'resolved', 'dismissed'])->default('pending');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users');
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            
            $table->timestamps();
            
            $table->index('reporter_id');
            $table->index(['reportable_type', 'reportable_id']);
            $table->index('status');
        });

        // Payouts (for providers/sellers)
        Schema::create('payouts', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('payout_number')->unique();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('LKR');
            
            // Bank details
            $table->string('bank_name')->nullable();
            $table->string('account_holder_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('branch_code')->nullable();
            
            // Or mobile money
            $table->string('mobile_number')->nullable();
            $table->enum('payout_method', ['bank_transfer', 'mobile_money', 'wallet'])->default('bank_transfer');
            
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->foreignUuid('processed_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index('payout_number');
            $table->index('user_id');
            $table->index('status');
        });

        // Bank accounts (for payout)
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('bank_name');
            $table->string('branch_name')->nullable();
            $table->string('account_holder_name');
            $table->string('account_number');
            $table->string('swift_code')->nullable();
            $table->string('iban')->nullable();
            
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            
            $table->timestamps();
            
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('coupon_usage');
        Schema::dropIfExists('coupons');
    }
};
