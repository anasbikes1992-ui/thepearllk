<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SME business listings (Yellow Pages style)
        Schema::create('sme_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('business_name');
            $table->string('slug')->unique();
            $table->text('description');
            
            // Business type
            $table->enum('business_type', [
                'retail', 'service', 'restaurant', 'healthcare', 
                'education', 'professional', 'manufacturing', 'other'
            ]);
            
            // Contact
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->json('social_links')->nullable(); // FB, IG, etc.
            
            // Location
            $table->string('address');
            $table->geography('location', 'POINT', 4326);
            $table->string('city');
            $table->string('province');
            
            // Operating hours
            $table->json('operating_hours')->nullable(); // {monday: {open: '09:00', close: '18:00'}, ...}
            
            // Premium subscription (MANDATORY LKR 6,500/month)
            $table->boolean('is_premium')->default(false);
            $table->decimal('monthly_premium_fee', 10, 2)->default(6500);
            $table->date('premium_paid_until')->nullable();
            $table->timestamp('premium_started_at')->nullable();
            
            // Premium features unlocked
            $table->boolean('can_list_products')->default(false); // Premium only
            $table->boolean('featured_placement')->default(false); // Premium only
            $table->integer('max_products')->default(0); // 0 for basic, unlimited for premium
            
            // Images
            $table->string('logo_url')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('photos')->nullable();
            
            // Verification
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            
            // Stats
            $table->integer('views_count')->default(0);
            $table->integer('products_count')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            
            // Status
            $table->enum('status', ['draft', 'pending', 'active', 'suspended'])->default('draft');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('owner_id');
            $table->index('business_type');
            $table->index('is_premium');
            $table->index('status');
        });

        DB::statement('CREATE INDEX sme_listings_location_idx ON sme_listings USING GIST (location)');
        DB::statement("CREATE INDEX sme_listings_search_idx ON sme_listings USING gin(to_tsvector('english', business_name || ' ' || description))");

        // SME products (PREMIUM FEATURE ONLY)
        Schema::create('sme_products', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('sme_listing_id')->constrained()->cascadeOnDelete();
            
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('sku')->nullable();
            
            // Pricing
            $table->decimal('price', 10, 2);
            $table->decimal('compare_at_price', 10, 2)->nullable(); // Original price for discount display
            $table->string('currency')->default('LKR');
            
            // Inventory
            $table->integer('stock_quantity')->nullable();
            $table->boolean('track_inventory')->default(false);
            $table->boolean('in_stock')->default(true);
            
            // Images
            $table->json('photos')->nullable();
            $table->string('main_photo_url')->nullable();
            
            // Variants (optional)
            $table->json('variants')->nullable(); // Size, color, etc.
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->integer('views_count')->default(0);
            $table->integer('order')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('sme_listing_id');
            $table->unique(['sme_listing_id', 'slug']);
        });

        DB::statement("CREATE INDEX sme_products_search_idx ON sme_products USING gin(to_tsvector('english', name || ' ' || COALESCE(description, '')))");

        // SME categories (specific to SME vertical)
        Schema::create('sme_categories', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignUuid('parent_id')->nullable()->constrained('sme_categories')->cascadeOnDelete();
            $table->string('icon')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('parent_id');
            $table->index('slug');
        });

        // SME inquiries (lead generation)
        Schema::create('sme_inquiries', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('sme_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete(); // Can be guest
            
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');
            
            $table->enum('status', ['new', 'replied', 'closed'])->default('new');
            $table->timestamp('replied_at')->nullable();
            
            $table->timestamps();
            
            $table->index('sme_listing_id');
            $table->index('status');
        });

        // SME operating hours helper
        Schema::create('sme_operating_hours', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('sme_listing_id')->constrained()->cascadeOnDelete();
            $table->enum('day', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            
            $table->unique(['sme_listing_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sme_operating_hours');
        Schema::dropIfExists('sme_inquiries');
        Schema::dropIfExists('sme_categories');
        Schema::dropIfExists('sme_products');
        Schema::dropIfExists('sme_listings');
    }
};
