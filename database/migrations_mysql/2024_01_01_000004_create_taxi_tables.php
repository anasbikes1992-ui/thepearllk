<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Taxi drivers (extended user profile for drivers)
        Schema::create('taxi_drivers', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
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
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->enum('online_status', ['offline', 'online', 'busy'])->default('offline');
            $table->timestamp('verified_at')->nullable();
            $table->char('verified_by', 36)->nullable();
            $table->foreign('verified_by')->references('id')->on('users');
            $table->string('current_location')->nullable(); // Use string for MySQL
            $table->decimal('current_heading', 5, 2)->nullable();
            $table->timestamp('location_updated_at')->nullable();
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

        // Taxi ride requests (Uber-like logic)
        Schema::create('taxi_rides', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('ride_number')->unique();
            $table->char('customer_id', 36);
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->char('driver_id', 36)->nullable();
            $table->foreign('driver_id')->references('id')->on('taxi_drivers');
            $table->string('pickup_address');
            $table->string('pickup_location')->nullable(); // Use string for MySQL
            $table->string('dropoff_address');
            $table->string('dropoff_location')->nullable(); // Use string for MySQL
            $table->json('route_polyline')->nullable();
            $table->decimal('estimated_distance', 10, 2)->nullable();
            $table->decimal('actual_distance', 10, 2)->nullable();
            $table->integer('estimated_duration')->nullable();
            $table->integer('actual_duration')->nullable();
            $table->decimal('base_fare', 10, 2);
            $table->decimal('distance_fare', 10, 2)->default(0);
            $table->decimal('time_fare', 10, 2)->default(0);
            $table->decimal('surge_multiplier', 5, 2)->default(1);
            $table->decimal('estimated_price', 10, 2);
            $table->decimal('final_price', 10, 2)->nullable();
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('driver_earnings', 10, 2)->default(0);
            $table->integer('passengers')->default(1);
            $table->text('customer_notes')->nullable();
            $table->enum('status', [
                'requesting', 'driver_found', 'driver_arriving', 'arrived', 
                'picked_up', 'in_progress', 'completed', 'cancelled', 'disputed'
            ])->default('requesting');
            $table->timestamp('driver_accepted_at')->nullable();
            $table->timestamp('driver_arrived_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['customer', 'driver', 'system'])->nullable();
            $table->text('cancellation_reason')->nullable();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('taxi_rides');
        Schema::dropIfExists('taxi_drivers');
    }
};
