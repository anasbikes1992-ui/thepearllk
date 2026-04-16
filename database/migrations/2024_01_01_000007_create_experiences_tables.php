<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tour guides/experience providers
        Schema::create('experience_providers', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('business_name');
            $table->text('bio');
            $table->json('languages_spoken'); // ['en', 'si', 'ta', etc.]
            $table->string('license_number')->nullable();
            $table->string('license_photo_url')->nullable();
            $table->date('license_expiry')->nullable();
            
            // Monthly fee subscription (MANDATORY LKR 29,500)
            $table->decimal('monthly_fee', 10, 2)->default(29500);
            $table->boolean('subscription_active')->default(false);
            $table->date('subscription_paid_until')->nullable();
            $table->timestamp('subscription_started_at')->nullable();
            
            // Verification
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            
            // Stats
            $table->integer('experiences_count')->default(0);
            $table->integer('total_bookings')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique('user_id');
            $table->index('status');
            $table->index('subscription_active');
        });

        // Experience listings (tours, guides, adventures)
        Schema::create('experience_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('provider_id')->constrained('experience_providers')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            
            // Experience type
            $table->enum('experience_type', [
                'guided_tour', 'adventure', 'cultural', 'wildlife', 
                'food_tour', 'day_trip', 'multi_day', 'workshop', 'other'
            ]);
            
            // Duration
            $table->integer('duration_hours');
            $table->integer('duration_days')->default(1);
            
            // Location & meeting point
            $table->string('meeting_point_address');
            $table->geography('meeting_point_location', 'POINT', 4326);
            $table->json('route_highlights')->nullable(); // Key stops/locations
            
            // Pricing
            $table->decimal('price_per_person', 10, 2);
            $table->string('currency')->default('LKR');
            $table->integer('min_participants')->default(1);
            $table->integer('max_participants')->default(20);
            
            // Includes
            $table->json('includes')->nullable(); // Transport, meals, tickets, etc.
            $table->json('excludes')->nullable();
            $table->json('requirements')->nullable(); // Fitness level, age limits, etc.
            
            // Images & media
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->string('video_url')->nullable();
            
            // Availability
            $table->json('available_days')->nullable(); // ['monday', 'tuesday', etc.]
            $table->time('start_time')->nullable();
            $table->json('blocked_dates')->nullable();
            
            // Languages
            $table->json('languages')->nullable(); // Languages offered
            
            // Status
            $table->enum('status', ['draft', 'pending', 'active', 'paused', 'archived'])->default('draft');
            $table->boolean('is_active')->default(true);
            
            // Stats
            $table->integer('views_count')->default(0);
            $table->integer('bookings_count')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('provider_id');
            $table->index('status');
            $table->index('experience_type');
        });

        DB::statement('CREATE INDEX experience_listings_location_idx ON experience_listings USING GIST (meeting_point_location)');
        DB::statement("CREATE INDEX experience_listings_search_idx ON experience_listings USING gin(to_tsvector('english', title || ' ' || description))");

        // Experience bookings
        Schema::create('experience_bookings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('booking_number')->unique();
            $table->foreignUuid('experience_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('provider_id')->constrained('experience_providers')->cascadeOnDelete();
            
            // Booking details
            $table->date('booking_date');
            $table->time('start_time')->nullable();
            $table->integer('participants');
            
            // Pricing
            $table->decimal('price_per_person', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('provider_earnings', 10, 2);
            
            // Customer details
            $table->json('participant_details')->nullable(); // Names, ages, etc.
            $table->text('special_requests')->nullable();
            
            // Payment
            $table->enum('payment_status', ['pending', 'paid', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            
            // Status
            $table->enum('status', [
                'pending', 'confirmed', 'in_progress', 'completed', 
                'cancelled', 'no_show'
            ])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['customer', 'provider', 'admin'])->nullable();
            $table->text('cancellation_reason')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('booking_number');
            $table->index('experience_listing_id');
            $table->index('customer_id');
            $table->index('provider_id');
            $table->index('booking_date');
            $table->index('status');
        });

        // Experience availability calendar
        Schema::create('experience_availability', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('experience_listing_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->integer('available_spots');
            $table->integer('booked_spots')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            
            $table->unique(['experience_listing_id', 'date', 'start_time']);
            $table->index(['experience_listing_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_availability');
        Schema::dropIfExists('experience_bookings');
        Schema::dropIfExists('experience_listings');
        Schema::dropIfExists('experience_providers');
    }
};
