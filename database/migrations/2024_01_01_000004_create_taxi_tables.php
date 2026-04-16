<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Taxi drivers (extended user profile for drivers)
        Schema::create('taxi_drivers', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('license_number')->unique();
            $table->string('license_photo_url');
            $table->date('license_expiry');
            $table->string('vehicle_make');
            $table->string('vehicle_model');
            $table->string('vehicle_plate')->unique();
            $table->string('vehicle_color');
            $table->integer('vehicle_year');
            $table->string('vehicle_photo_url')->nullable();
            $table->string('insurance_document_url');
            $table->date('insurance_expiry');
            
            // Status
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->enum('online_status', ['offline', 'online', 'busy'])->default('offline');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            
            // Last known location
            $table->geography('current_location', 'POINT', 4326)->nullable();
            $table->decimal('current_heading', 5, 2)->nullable(); // Bearing/direction
            $table->timestamp('location_updated_at')->nullable();
            
            // Stats
            $table->integer('completed_rides')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            $table->decimal('total_earnings', 10, 2)->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique('user_id');
            $table->index('status');
            $table->index('online_status');
        });

        DB::statement('CREATE INDEX taxi_drivers_location_idx ON taxi_drivers USING GIST (current_location)');

        // Taxi ride requests (Uber-like logic)
        Schema::create('taxi_rides', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('ride_number')->unique();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('driver_id')->nullable()->constrained('taxi_drivers');
            
            // Pickup
            $table->string('pickup_address');
            $table->geography('pickup_location', 'POINT', 4326);
            
            // Dropoff
            $table->string('dropoff_address');
            $table->geography('dropoff_location', 'POINT', 4326);
            
            // Route & distance
            $table->json('route_polyline')->nullable(); // Encoded polyline
            $table->decimal('estimated_distance', 10, 2)->nullable(); // km
            $table->decimal('actual_distance', 10, 2)->nullable();
            $table->integer('estimated_duration')->nullable(); // minutes
            $table->integer('actual_duration')->nullable();
            
            // Pricing
            $table->decimal('base_fare', 10, 2);
            $table->decimal('distance_fare', 10, 2)->default(0);
            $table->decimal('time_fare', 10, 2)->default(0);
            $table->decimal('surge_multiplier', 5, 2)->default(1); // 1.0 = no surge
            $table->decimal('estimated_price', 10, 2);
            $table->decimal('final_price', 10, 2)->nullable();
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('driver_earnings', 10, 2)->default(0);
            
            // Ride details
            $table->integer('passengers')->default(1);
            $table->text('customer_notes')->nullable();
            
            // Status
            $table->enum('status', [
                'requesting', 'driver_found', 'driver_arriving', 'arrived', 
                'picked_up', 'in_progress', 'completed', 'cancelled', 'disputed'
            ])->default('requesting');
            
            // Timestamps
            $table->timestamp('driver_accepted_at')->nullable();
            $table->timestamp('driver_arrived_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['customer', 'driver', 'system'])->nullable();
            $table->text('cancellation_reason')->nullable();
            
            // Payment
            $table->enum('payment_method', ['cash', 'wallet', 'card'])->default('wallet');
            $table->enum('payment_status', ['pending', 'paid', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('customer_id');
            $table->index('driver_id');
            $table->index('status');
            $table->index('ride_number');
        });

        DB::statement('CREATE INDEX taxi_rides_pickup_idx ON taxi_rides USING GIST (pickup_location)');
        DB::statement('CREATE INDEX taxi_rides_dropoff_idx ON taxi_rides USING GIST (dropoff_location)');

        // Driver location history (for real-time tracking)
        Schema::create('taxi_driver_locations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('driver_id')->constrained('taxi_drivers')->cascadeOnDelete();
            $table->foreignUuid('ride_id')->nullable()->constrained('taxi_rides');
            $table->geography('location', 'POINT', 4326);
            $table->decimal('heading', 5, 2)->nullable();
            $table->decimal('speed', 5, 2)->nullable(); // km/h
            $table->decimal('accuracy', 5, 2)->nullable(); // meters
            $table->timestamp('recorded_at');
            $table->timestamps();
            
            $table->index('driver_id');
            $table->index('ride_id');
            $table->index('recorded_at');
        });

        DB::statement('CREATE INDEX taxi_driver_locations_location_idx ON taxi_driver_locations USING GIST (location)');

        // Surge pricing zones
        Schema::create('taxi_surge_zones', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('name');
            $table->geography('zone', 'POLYGON', 4326);
            $table->decimal('multiplier', 5, 2)->default(1);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('is_active');
            $table->index(['starts_at', 'ends_at']);
        });

        DB::statement('CREATE INDEX taxi_surge_zones_zone_idx ON taxi_surge_zones USING GIST (zone)');
    }

    public function down(): void
    {
        Schema::dropIfExists('taxi_surge_zones');
        Schema::dropIfExists('taxi_driver_locations');
        Schema::dropIfExists('taxi_rides');
        Schema::dropIfExists('taxi_drivers');
    }
};
