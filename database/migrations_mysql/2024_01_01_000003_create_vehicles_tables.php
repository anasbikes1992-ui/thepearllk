<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vehicle listings (rentals with/without driver)
        Schema::create('vehicle_listings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('provider_id', 36);
            $table->foreign('provider_id')->references('id')->on('users')->onDelete('cascade');
            $table->char('category_id', 36)->nullable();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->char('location_id', 36)->nullable();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            $table->string('make');
            $table->string('model');
            $table->integer('year');
            $table->string('license_plate')->unique();
            $table->enum('vehicle_type', ['car', 'van', 'suv', 'bike', 'tuk_tuk', 'bus', 'luxury']);
            $table->enum('transmission', ['manual', 'automatic']);
            $table->enum('fuel_type', ['petrol', 'diesel', 'hybrid', 'electric']);
            $table->integer('seats');
            $table->string('color')->nullable();
            $table->integer('mileage')->nullable();
            $table->decimal('price_per_day', 10, 2);
            $table->decimal('price_per_week', 10, 2)->nullable();
            $table->decimal('price_per_month', 10, 2)->nullable();
            $table->decimal('price_with_driver_per_day', 10, 2)->nullable();
            $table->decimal('extra_km_charge', 10, 2)->default(0);
            $table->integer('included_km_per_day')->default(100);
            $table->decimal('refundable_deposit', 10, 2);
            $table->decimal('monthly_listing_fee', 10, 2)->default(9500);
            $table->boolean('subscription_active')->default(false);
            $table->date('subscription_paid_until')->nullable();
            $table->boolean('driver_available')->default(false);
            $table->text('driver_details')->nullable();
            $table->json('features')->nullable();
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->string('insurance_document_url')->nullable();
            $table->string('registration_document_url')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('registration_expiry')->nullable();
            $table->string('pickup_address');
            $table->string('pickup_location')->nullable(); // Use string for MySQL
            $table->boolean('delivery_available')->default(false);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->json('blocked_dates')->nullable();
            $table->boolean('instant_booking')->default(false);
            $table->integer('min_rental_days')->default(1);
            $table->integer('max_rental_days')->nullable();
            $table->integer('min_driver_age')->default(21);
            $table->text('rental_terms')->nullable();
            $table->text('cancellation_policy')->nullable();
            $table->enum('status', ['draft', 'pending', 'active', 'inactive', 'suspended'])->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->char('verified_by', 36)->nullable();
            $table->foreign('verified_by')->references('id')->on('users');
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

        // Vehicle bookings/rentals
        Schema::create('vehicle_bookings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('booking_number')->unique();
            $table->char('vehicle_listing_id', 36);
            $table->foreign('vehicle_listing_id')->references('id')->on('vehicle_listings')->onDelete('cascade');
            $table->char('customer_id', 36);
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->char('provider_id', 36);
            $table->foreign('provider_id')->references('id')->on('users')->onDelete('cascade');
            $table->dateTime('pickup_datetime');
            $table->dateTime('return_datetime');
            $table->integer('rental_days');
            $table->boolean('with_driver')->default(false);
            // ... (continue adapting the rest as needed)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_bookings');
        Schema::dropIfExists('vehicle_listings');
    }
};
