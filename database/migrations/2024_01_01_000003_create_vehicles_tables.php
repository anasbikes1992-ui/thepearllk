<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Vehicle listings (rentals with/without driver)
        Schema::create('vehicle_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            
            // Vehicle details
            $table->string('make'); // Toyota, Honda, etc.
            $table->string('model'); // Prius, CR-V, etc.
            $table->integer('year');
            $table->string('license_plate')->unique();
            $table->enum('vehicle_type', [
                'car', 'van', 'suv', 'bike', 'tuk_tuk', 'bus', 'luxury'
            ]);
            $table->enum('transmission', ['manual', 'automatic']);
            $table->enum('fuel_type', ['petrol', 'diesel', 'hybrid', 'electric']);
            $table->integer('seats');
            $table->string('color')->nullable();
            $table->integer('mileage')->nullable(); // km
            
            // Pricing
            $table->decimal('price_per_day', 10, 2);
            $table->decimal('price_per_week', 10, 2)->nullable();
            $table->decimal('price_per_month', 10, 2)->nullable();
            $table->decimal('price_with_driver_per_day', 10, 2)->nullable();
            $table->decimal('extra_km_charge', 10, 2)->default(0); // Per km beyond included
            $table->integer('included_km_per_day')->default(100);
            $table->decimal('refundable_deposit', 10, 2); // Mandatory deposit
            
            // Subscription fee (LKR 9,500 monthly per vehicle)
            $table->decimal('monthly_listing_fee', 10, 2)->default(9500);
            $table->boolean('subscription_active')->default(false);
            $table->date('subscription_paid_until')->nullable();
            
            // Driver availability
            $table->boolean('driver_available')->default(false);
            $table->text('driver_details')->nullable();
            
            // Features
            $table->json('features')->nullable(); // AC, GPS, Bluetooth, etc.
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            
            // Documents
            $table->string('insurance_document_url')->nullable();
            $table->string('registration_document_url')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('registration_expiry')->nullable();
            
            // Location
            $table->string('pickup_address');
            $table->geography('pickup_location', 'POINT', 4326);
            $table->boolean('delivery_available')->default(false);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            
            // Availability
            $table->json('blocked_dates')->nullable();
            $table->boolean('instant_booking')->default(false);
            
            // Rules
            $table->integer('min_rental_days')->default(1);
            $table->integer('max_rental_days')->nullable();
            $table->integer('min_driver_age')->default(21);
            $table->text('rental_terms')->nullable();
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
            $table->index('status');
            $table->index('vehicle_type');
            $table->index('transmission');
            $table->index('subscription_active');
        });

        DB::statement('CREATE INDEX vehicle_listings_location_idx ON vehicle_listings USING GIST (pickup_location)');

        // Vehicle bookings/rentals
        Schema::create('vehicle_bookings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('booking_number')->unique();
            $table->foreignUuid('vehicle_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('provider_id')->constrained('users')->cascadeOnDelete();
            
            // Dates & duration
            $table->dateTime('pickup_datetime');
            $table->dateTime('return_datetime');
            $table->integer('rental_days');
            
            // Driver option
            $table->boolean('with_driver')->default(false);
            $table->foreignUuid('assigned_driver_id')->nullable()->constrained('users');
            
            // Pricing
            $table->decimal('base_price', 10, 2);
            $table->decimal('driver_fee', 10, 2)->default(0);
            $table->decimal('extra_km_charge', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2);
            $table->decimal('refundable_deposit', 10, 2);
            $table->decimal('deposit_returned', 10, 2)->default(0);
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('provider_earnings', 10, 2)->default(0);
            
            // Pickup/return
            $table->string('pickup_address');
            $table->geography('pickup_location', 'POINT', 4326)->nullable();
            $table->string('return_address')->nullable();
            $table->geography('return_location', 'POINT', 4326)->nullable();
            
            // Mileage tracking
            $table->integer('start_mileage')->nullable();
            $table->integer('end_mileage')->nullable();
            $table->integer('km_driven')->nullable();
            
            // Payment
            $table->enum('payment_status', ['pending', 'paid', 'refunded', 'partial_refund'])->default('pending');
            $table->string('payment_id')->nullable();
            $table->boolean('deposit_paid')->default(false);
            $table->boolean('deposit_refunded')->default(false);
            
            // Status
            $table->enum('status', [
                'pending', 'confirmed', 'picked_up', 'in_use', 'returned', 
                'completed', 'cancelled', 'disputed'
            ])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Inspection reports
            $table->json('pickup_inspection')->nullable(); // Photos, notes
            $table->json('return_inspection')->nullable();
            $table->text('damage_notes')->nullable();
            $table->decimal('damage_charges', 10, 2)->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('vehicle_listing_id');
            $table->index('customer_id');
            $table->index('provider_id');
            $table->index('status');
            $table->index(['pickup_datetime', 'return_datetime']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_bookings');
        Schema::dropIfExists('vehicle_listings');
    }
};
