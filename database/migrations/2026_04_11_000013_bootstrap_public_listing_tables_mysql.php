<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stays_listings')) {
            Schema::create('stays_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->decimal('price_per_night', 12, 2)->default(0);
                $table->decimal('rating_average', 3, 2)->default(0);
                $table->unsignedInteger('max_guests')->default(1);
                $table->json('amenities')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('vehicle_listings')) {
            Schema::create('vehicle_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('make')->nullable();
                $table->string('model')->nullable();
                $table->unsignedInteger('year')->nullable();
                $table->string('vehicle_type')->nullable();
                $table->string('transmission')->nullable();
                $table->string('fuel_type')->nullable();
                $table->decimal('price_per_day', 12, 2)->default(0);
                $table->unsignedInteger('mileage_limit_km_per_day')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('event_listings')) {
            Schema::create('event_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->decimal('commission_rate', 5, 2)->default(0);
                $table->unsignedInteger('reviews_count')->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('property_listings')) {
            Schema::create('property_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('property_type')->nullable();
                $table->decimal('price', 14, 2)->default(0);
                $table->unsignedInteger('bedrooms')->default(0);
                $table->decimal('land_size', 12, 2)->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('experience_listings')) {
            Schema::create('experience_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('duration_hours')->nullable();
                $table->decimal('price_per_person', 12, 2)->default(0);
                $table->unsignedInteger('max_participants')->default(1);
                $table->decimal('rating_average', 3, 2)->default(0);
                $table->unsignedInteger('reviews_count')->default(0);
                $table->json('languages')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('sme_listings')) {
            Schema::create('sme_listings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('active');
                $table->string('business_name')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_premium')->default(false);
                $table->decimal('rating_average', 3, 2)->default(0);
                $table->unsignedBigInteger('views_count')->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sme_listings');
        Schema::dropIfExists('experience_listings');
        Schema::dropIfExists('property_listings');
        Schema::dropIfExists('event_listings');
        Schema::dropIfExists('vehicle_listings');
        Schema::dropIfExists('stays_listings');
    }
};
