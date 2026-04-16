<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Subscriptions (unified subscription system)
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->enum('subscription_type', [
                'vehicle_listing',       // LKR 9,500/month
                'experience_provider',   // LKR 29,500/month
                'sme_premium',          // LKR 6,500/month
                'social_premium'        // LKR 3,300/month
            ]);
            
            // Reference to specific listing (polymorphic)
            $table->string('subscribable_type')->nullable(); // Model class
            $table->uuid('subscribable_id')->nullable(); // Model ID
            
            // Billing
            $table->decimal('monthly_fee', 10, 2);
            $table->string('currency')->default('LKR');
            $table->date('current_period_starts_at');
            $table->date('current_period_ends_at');
            $table->date('next_billing_date')->nullable();
            
            // Status
            $table->enum('status', ['active', 'past_due', 'cancelled', 'expired'])->default('active');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['user', 'admin', 'system'])->nullable();
            $table->text('cancellation_reason')->nullable();
            
            // Auto-renewal
            $table->boolean('auto_renew')->default(true);
            
            // Stats
            $table->integer('total_billing_cycles')->default(0);
            $table->decimal('total_paid', 12, 2)->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('user_id');
            $table->index('subscription_type');
            $table->index('status');
            $table->index(['subscribable_type', 'subscribable_id']);
        });

        // Subscription transactions (billing history)
        Schema::create('subscription_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('transaction_number')->unique();
            $table->decimal('amount', 10, 2);
            $table->string('currency')->default('LKR');
            
            $table->enum('type', ['initial', 'renewal', 'refund', 'late_fee'])->default('renewal');
            $table->date('period_start');
            $table->date('period_end');
            
            // Payment
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            
            // Failure handling
            $table->integer('retry_count')->default(0);
            $table->text('failure_reason')->nullable();
            
            $table->timestamps();
            
            $table->index('subscription_id');
            $table->index('transaction_number');
            $table->index('payment_status');
        });

        // Reviews (universal review system)
        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('reviewer_id')->constrained('users')->cascadeOnDelete();
            
            // Polymorphic reviewable
            $table->string('reviewable_type'); // Stays, Vehicle, Event, Experience, SME, etc.
            $table->uuid('reviewable_id');
            
            // Booking/transaction reference (if applicable)
            $table->string('booking_type')->nullable();
            $table->uuid('booking_id')->nullable();
            
            $table->integer('rating'); // 1-5 stars
            $table->text('comment')->nullable();
            $table->json('photos')->nullable(); // Review photos
            
            // Helpful votes
            $table->integer('helpful_count')->default(0);
            $table->integer('not_helpful_count')->default(0);
            
            // Moderation
            $table->boolean('is_verified')->default(false); // Verified purchase
            $table->boolean('is_approved')->default(true);
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('reviewer_id');
            $table->index(['reviewable_type', 'reviewable_id']);
            $table->index('rating');
        });

        // Review responses (provider replies)
        Schema::create('review_responses', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('review_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('responder_id')->constrained('users')->cascadeOnDelete();
            $table->text('response');
            $table->timestamps();
            
            $table->index('review_id');
        });

        // Review helpful votes
        Schema::create('review_helpful_votes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('review_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_helpful'); // true = helpful, false = not helpful
            $table->timestamps();
            
            $table->unique(['review_id', 'user_id']);
        });

        // Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('type'); // NotificationClass name
            $table->string('notifiable_type')->nullable();
            $table->uuid('notifiable_id')->nullable();
            
            $table->json('data'); // Notification payload
            $table->string('title');
            $table->text('message');
            
            // Channels
            $table->boolean('sent_via_push')->default(false);
            $table->boolean('sent_via_email')->default(false);
            $table->boolean('sent_via_sms')->default(false);
            
            // Status
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index(['user_id', 'is_read']);
            $table->index(['notifiable_type', 'notifiable_id']);
        });

        // Notification preferences
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('notification_type'); // booking_confirmed, payment_received, etc.
            $table->boolean('email_enabled')->default(true);
            $table->boolean('push_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            
            $table->timestamps();
            
            $table->unique(['user_id', 'notification_type']);
        });

        // Payments (unified payment tracking)
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('payment_number')->unique();
            $table->foreignUuid('payer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('payee_id')->nullable()->constrained('users'); // Seller/provider
            
            // Polymorphic payable
            $table->string('payable_type'); // Booking, Purchase, Subscription, etc.
            $table->uuid('payable_id');
            
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('LKR');
            
            // Payment gateway (WebxPay only)
            $table->enum('payment_method', ['webxpay_card', 'webxpay_bank', 'wallet', 'cash'])->default('webxpay_card');
            $table->string('gateway')->default('webxpay');
            $table->string('gateway_transaction_id')->nullable();
            $table->json('gateway_response')->nullable();
            
            // Status
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('failure_reason')->nullable();
            
            // Metadata
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            
            $table->index('payment_number');
            $table->index('payer_id');
            $table->index(['payable_type', 'payable_id']);
            $table->index('status');
        });

        // Payment refunds
        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete();
            $table->string('refund_number')->unique();
            
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('LKR');
            $table->text('reason');
            
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('gateway_refund_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            $table->foreignUuid('processed_by')->nullable()->constrained('users');
            
            $table->timestamps();
            
            $table->index('payment_id');
            $table->index('refund_number');
        });

        // Disputes
        Schema::create('disputes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('dispute_number')->unique();
            $table->foreignUuid('complainant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('respondent_id')->constrained('users')->cascadeOnDelete();
            
            // Related entity
            $table->string('disputable_type');
            $table->uuid('disputable_id');
            
            $table->string('subject');
            $table->text('description');
            $table->json('evidence')->nullable(); // Photos, documents
            
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed', 'escalated'])->default('open');
            $table->enum('resolution', ['refund', 'partial_refund', 'no_action', 'other'])->nullable();
            $table->text('resolution_notes')->nullable();
            
            $table->foreignUuid('assigned_to')->nullable()->constrained('users'); // Admin handling
            $table->timestamp('resolved_at')->nullable();
            
            $table->timestamps();
            
            $table->index('dispute_number');
            $table->index('complainant_id');
            $table->index('respondent_id');
            $table->index(['disputable_type', 'disputable_id']);
            $table->index('status');
        });

        // Dispute messages
        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            
            $table->text('message');
            $table->json('attachments')->nullable();
            $table->boolean('is_internal')->default(false); // Admin-only notes
            
            $table->timestamps();
            
            $table->index('dispute_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_messages');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('review_helpful_votes');
        Schema::dropIfExists('review_responses');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('subscription_transactions');
        Schema::dropIfExists('subscriptions');
    }
};
