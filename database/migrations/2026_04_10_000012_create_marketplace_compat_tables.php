<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('verticals')) {
            Schema::create('verticals', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('icon')->nullable();
                $table->string('color')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('order')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('listings')) {
            Schema::create('listings', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('vertical_id')->nullable()->constrained('verticals')->nullOnDelete();
                $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();

                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description')->nullable();

                $table->decimal('price', 12, 2)->default(0);
                $table->string('currency', 3)->default('LKR');
                $table->string('price_unit')->nullable();

                $table->string('location')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('country')->nullable();
                $table->string('postal_code')->nullable();

                $table->enum('status', ['draft', 'pending', 'active', 'inactive', 'suspended', 'rejected'])->default('pending');
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_verified')->default(false);
                $table->boolean('instant_booking')->default(false);

                $table->integer('min_booking_hours')->nullable();
                $table->integer('max_booking_hours')->nullable();
                $table->string('cancellation_policy')->nullable();

                $table->unsignedBigInteger('views_count')->default(0);
                $table->unsignedBigInteger('bookings_count')->default(0);
                $table->decimal('rating', 3, 2)->default(0);
                $table->unsignedBigInteger('reviews_count')->default(0);

                $table->timestamp('approved_at')->nullable();
                $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->foreignUuid('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable();
                $table->timestamp('suspended_at')->nullable();
                $table->foreignUuid('suspended_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('suspension_reason')->nullable();

                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'status']);
                $table->index(['vertical_id', 'status']);
            });
        }

        if (!Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('listing_id')->constrained('listings')->cascadeOnDelete();

                $table->string('booking_reference')->unique();
                $table->timestamp('start_date');
                $table->timestamp('end_date');
                $table->unsignedInteger('guests_count')->default(1);

                $table->decimal('base_price', 12, 2)->default(0);
                $table->decimal('service_fee', 12, 2)->default(0);
                $table->decimal('tax', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('currency', 3)->default('LKR');

                $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'disputed'])->default('pending');
                $table->text('special_requests')->nullable();
                $table->enum('cancelled_by', ['customer', 'provider', 'admin'])->nullable();
                $table->text('cancellation_reason')->nullable();

                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['listing_id', 'status']);
                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('media')) {
            Schema::create('media', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->foreignUuid('listing_id')->constrained('listings')->cascadeOnDelete();
                $table->string('type')->default('image');
                $table->string('url');
                $table->string('path')->nullable();
                $table->unsignedInteger('order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('availabilities')) {
            Schema::create('availabilities', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->foreignUuid('listing_id')->constrained('listings')->cascadeOnDelete();
                $table->date('date')->nullable();
                $table->boolean('is_available')->default(true);
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->decimal('price_override', 12, 2)->nullable();
                $table->timestamps();
                $table->index(['listing_id', 'date']);
            });
        }

        if (!Schema::hasTable('listing_amenities')) {
            Schema::create('listing_amenities', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->foreignUuid('listing_id')->constrained('listings')->cascadeOnDelete();
                $table->foreignUuid('amenity_id')->constrained('amenities')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['listing_id', 'amenity_id']);
            });
        }

        if (!Schema::hasTable('admin_settings')) {
            Schema::create('admin_settings', function (Blueprint $table) {
                $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->string('category')->default('general');
                $table->text('description')->nullable();
                $table->boolean('is_public')->default(false);
                $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_settings');
        Schema::dropIfExists('listing_amenities');
        Schema::dropIfExists('availabilities');
        Schema::dropIfExists('media');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('verticals');
    }
};
