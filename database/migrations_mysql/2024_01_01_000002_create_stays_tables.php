<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stays listings (hotels, villas, guesthouses)
        Schema::create('stays_listings', function (Blueprint $table) {
            $table->char('id', 36)->primary(); // UUID as CHAR(36) for MySQL
            $table->char('provider_id', 36);
            $table->foreign('provider_id')->references('id')->on('users')->onDelete('cascade');
            $table->char('category_id', 36)->nullable();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->char('location_id', 36)->nullable();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            $table->decimal('price_per_night', 10, 2);
            $table->decimal('cleaning_fee', 10, 2)->default(0);
            $table->decimal('service_charge_percentage', 5, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(12);
            $table->decimal('tourism_tax_rate', 5, 2)->default(1);
            $table->enum('property_type', ['hotel', 'villa', 'guesthouse', 'apartment', 'resort', 'hostel']);
            $table->integer('bedrooms')->default(1);
            $table->integer('bathrooms')->default(1);
            $table->integer('beds')->default(1);
            $table->integer('max_guests')->default(2);
            $table->integer('min_stay_nights')->default(1);
            $table->integer('max_stay_nights')->nullable();
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('city');
            $table->string('postal_code')->nullable();
            $table->string('location')->nullable(); // Use string for MySQL
            $table->boolean('airport_transfer_available')->default(false);
            $table->decimal('airport_transfer_price', 10, 2)->nullable();
            $table->boolean('taxi_service_available')->default(false);
            $table->boolean('driver_service_available')->default(false);
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('blocked_dates')->nullable();
            $table->boolean('instant_booking')->default(false);
            $table->time('check_in_from')->default('14:00');
            $table->time('check_in_to')->default('22:00');
            $table->time('check_out_from')->default('08:00');
            $table->time('check_out_to')->default('11:00');
            $table->text('house_rules')->nullable();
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
            $table->index('category_id');
            $table->index('status');
            $table->index('property_type');
            $table->index(['price_per_night', 'status']);
        });

        // Stays amenities (pivot)
        Schema::create('stays_amenities', function (Blueprint $table) {
            $table->char('stays_listing_id', 36);
            $table->char('amenity_id', 36);
            $table->foreign('stays_listing_id')->references('id')->on('stays_listings')->onDelete('cascade');
            $table->foreign('amenity_id')->references('id')->on('amenities')->onDelete('cascade');
            $table->primary(['stays_listing_id', 'amenity_id']);
        });

        // Stays bookings
        Schema::create('stays_bookings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('booking_number')->unique();
            $table->char('stays_listing_id', 36);
            $table->foreign('stays_listing_id')->references('id')->on('stays_listings')->onDelete('cascade');
            $table->char('customer_id', 36);
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->char('provider_id', 36);
            $table->foreign('provider_id')->references('id')->on('users')->onDelete('cascade');
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->integer('nights');
            $table->integer('guests');
            $table->decimal('base_price', 10, 2);
            $table->decimal('cleaning_fee', 10, 2)->default(0);
            $table->decimal('service_charge', 10, 2)->default(0);
            $table->decimal('vat_amount', 10, 2)->default(0);
            $table->decimal('tourism_tax', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->decimal('provider_earnings', 10, 2)->default(0);
            $table->boolean('airport_transfer_included')->default(false);
            $table->decimal('transport_price', 10, 2)->nullable();
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            $table->string('payment_method')->nullable();
            $table->enum('status', [
                'pending', 'confirmed', 'checked_in', 'checked_out', 
                'completed', 'cancelled', 'disputed'
            ])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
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
