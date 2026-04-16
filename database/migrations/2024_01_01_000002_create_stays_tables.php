<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Stays listings (hotels, villas, guesthouses)
        Schema::create('stays_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            
            // Pricing
            $table->decimal('price_per_night', 10, 2);
            $table->decimal('cleaning_fee', 10, 2)->default(0);
            $table->decimal('service_charge_percentage', 5, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(12); // Sri Lanka VAT
            $table->decimal('tourism_tax_rate', 5, 2)->default(1);
            
            // Property details
            $table->enum('property_type', ['hotel', 'villa', 'guesthouse', 'apartment', 'resort', 'hostel']);
            $table->integer('bedrooms')->default(1);
            $table->integer('bathrooms')->default(1);
            $table->integer('beds')->default(1);
            $table->integer('max_guests')->default(2);
            $table->integer('min_stay_nights')->default(1);
            $table->integer('max_stay_nights')->nullable();
            
            // Address & location
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('city');
            $table->string('postal_code')->nullable();
            $table->geography('location', 'POINT', 4326); // PostGIS
            
            // Transport bundling option
            $table->boolean('airport_transfer_available')->default(false);
            $table->decimal('airport_transfer_price', 10, 2)->nullable();
            $table->boolean('taxi_service_available')->default(false);
            $table->boolean('driver_service_available')->default(false);
            
            // Photos
            $table->json('photos')->nullable(); // Array of URLs
            $table->string('cover_photo_url')->nullable();
            
            // Availability
            $table->json('blocked_dates')->nullable(); // Array of date strings
            $table->boolean('instant_booking')->default(false);
            
            // Check-in/out times
            $table->time('check_in_from')->default('14:00');
            $table->time('check_in_to')->default('22:00');
            $table->time('check_out_from')->default('08:00');
            $table->time('check_out_to')->default('11:00');
            
            // Rules
            $table->text('house_rules')->nullable();
            $table->text('cancellation_policy')->nullable();
            
            // Status
            $table->enum('status', ['draft', 'pending', 'active', 'inactive', 'suspended'])->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            
            // Stats
            $table->integer('views_count')->default(0);
            $table->integer('bookings_count')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('provider_id');
            $table->index('category_id');
            $table->index('status');
            $table->index('property_type');
            $table->index(['price_per_night', 'status']);
        });

        DB::statement('CREATE INDEX stays_listings_location_idx ON stays_listings USING GIST (location)');
        DB::statement("CREATE INDEX stays_listings_search_idx ON stays_listings USING gin(to_tsvector('english', title || ' ' || description))");

        // Stays amenities (pivot)
        Schema::create('stays_amenities', function (Blueprint $table) {
            $table->foreignUuid('stays_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('amenity_id')->constrained()->cascadeOnDelete();
            $table->primary(['stays_listing_id', 'amenity_id']);
        });

        // Stays bookings
        Schema::create('stays_bookings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('booking_number')->unique();
            $table->foreignUuid('stays_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('provider_id')->constrained('users')->cascadeOnDelete();
            
            // Dates
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->integer('nights');
            $table->integer('guests');
            
            // Pricing breakdown
            $table->decimal('base_price', 10, 2);
            $table->decimal('cleaning_fee', 10, 2)->default(0);
            $table->decimal('service_charge', 10, 2)->default(0);
            $table->decimal('vat_amount', 10, 2)->default(0);
            $table->decimal('tourism_tax', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('provider_earnings', 10, 2)->default(0);
            
            // Transport bundle (optional)
            $table->boolean('airport_transfer_included')->default(false);
            $table->decimal('transport_price', 10, 2)->nullable();
            
            // Payment
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            $table->string('payment_method')->nullable();
            
            // Status
            $table->enum('status', [
                'pending', 'confirmed', 'checked_in', 'checked_out', 
                'completed', 'cancelled', 'disputed'
            ])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            
            // Guest details
            $table->json('guest_details')->nullable();
            $table->text('special_requests')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('stays_listing_id');
            $table->index('customer_id');
            $table->index('provider_id');
            $table->index('status');
            $table->index(['check_in_date', 'check_out_date']);
            $table->index('booking_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stays_bookings');
        Schema::dropIfExists('stays_amenities');
        Schema::dropIfExists('stays_listings');
    }
};
