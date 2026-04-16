<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Property listings
        Schema::create('property_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            
            // Property type
            $table->enum('property_type', [
                'house', 'apartment', 'condo', 'villa', 'land', 
                'commercial', 'warehouse', 'office', 'other'
            ]);
            $table->enum('listing_type', ['sale', 'rent'])->default('sale');
            
            // Location
            $table->string('address');
            $table->geography('location', 'POINT', 4326);
            $table->string('city');
            $table->string('province');
            $table->string('postal_code')->nullable();
            
            // Specifications
            $table->integer('bedrooms')->nullable();
            $table->integer('bathrooms')->nullable();
            $table->integer('parking_spots')->nullable();
            $table->decimal('land_size', 10, 2)->nullable(); // Perches or sqm
            $table->string('land_size_unit')->default('perches');
            $table->decimal('built_area', 10, 2)->nullable(); // sqft or sqm
            $table->string('built_area_unit')->default('sqft');
            $table->integer('floors')->nullable();
            $table->integer('year_built')->nullable();
            
            // Pricing
            $table->decimal('price', 15, 2); // Main price
            $table->string('currency')->default('LKR');
            $table->decimal('price_per_unit', 10, 2)->nullable(); // Price per perch/sqft
            
            // Platform commission & cashback (MANDATORY FEATURE)
            $table->decimal('commission_rate', 5, 2)->default(2); // 2% default
            $table->decimal('cashback_rate', 5, 2)->default(0.5); // 0.5% default
            
            // Legal documents (ALL MANDATORY)
            $table->string('deed_photo_url'); // Deed scan/photo
            $table->string('ownership_type')->default('freehold'); // freehold, leasehold, etc.
            $table->string('title_deed_number')->nullable();
            $table->boolean('clear_title')->default(false);
            $table->boolean('encumbrance_certificate_verified')->default(false);
            
            // Images
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('floor_plans')->nullable();
            $table->string('video_url')->nullable();
            
            // Features
            $table->json('features')->nullable(); // Pool, garden, solar, etc.
            
            // Status
            $table->enum('status', ['draft', 'pending_verification', 'active', 'sold', 'rented', 'cancelled'])->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->text('verification_notes')->nullable();
            
            // Stats
            $table->integer('views_count')->default(0);
            $table->integer('inquiries_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('seller_id');
            $table->index('property_type');
            $table->index('listing_type');
            $table->index('status');
        });

        DB::statement('CREATE INDEX property_listings_location_idx ON property_listings USING GIST (location)');
        DB::statement("CREATE INDEX property_listings_search_idx ON property_listings USING gin(to_tsvector('english', title || ' ' || description))");

        // Property documents (for transparency)
        Schema::create('property_documents', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('property_listing_id')->constrained()->cascadeOnDelete();
            $table->enum('document_type', [
                'deed', 'plan', 'survey', 'encumbrance_certificate', 
                'tax_receipt', 'utility_bill', 'other'
            ]);
            $table->string('document_url');
            $table->string('original_name')->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->timestamps();
            
            $table->index('property_listing_id');
        });

        // Broker authorizations (MANDATORY for commission/cashback)
        Schema::create('broker_authorizations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('property_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('broker_id')->constrained('users'); // The broker user
            $table->foreignUuid('seller_id')->constrained('users'); // Owner
            
            // Authorization documents
            $table->string('consent_letter_url'); // Seller's consent for broker
            $table->string('indemnity_document_url'); // Legal indemnity
            $table->timestamp('authorized_at');
            $table->timestamp('expires_at')->nullable();
            
            // Status
            $table->enum('status', ['pending', 'approved', 'rejected', 'expired'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index('property_listing_id');
            $table->index('broker_id');
            $table->index('status');
        });

        // Property sales (track commission and cashback)
        Schema::create('property_sales', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('sale_number')->unique();
            $table->foreignUuid('property_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('seller_id')->constrained('users');
            $table->foreignUuid('buyer_id')->constrained('users');
            $table->foreignUuid('broker_id')->nullable()->constrained('users'); // If broker involved
            
            // Pricing
            $table->decimal('agreed_price', 15, 2);
            $table->string('currency')->default('LKR');
            
            // Platform fees
            $table->decimal('commission_rate', 5, 2); // Captured at sale time
            $table->decimal('commission_amount', 12, 2);
            $table->decimal('seller_earnings', 15, 2);
            
            // Promo cashback (MANDATORY FEATURE)
            $table->string('promo_code')->nullable();
            $table->decimal('cashback_rate', 5, 2)->nullable(); // 0.5% default
            $table->decimal('cashback_amount', 10, 2)->default(0);
            $table->timestamp('cashback_credited_at')->nullable();
            
            // Payment tracking
            $table->enum('payment_status', ['pending', 'deposit_paid', 'fully_paid', 'refunded'])->default('pending');
            $table->decimal('deposit_amount', 15, 2)->nullable();
            $table->timestamp('deposit_paid_at')->nullable();
            $table->timestamp('full_payment_at')->nullable();
            
            // Status
            $table->enum('status', ['draft', 'pending', 'completed', 'cancelled'])->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index('sale_number');
            $table->index('property_listing_id');
            $table->index('seller_id');
            $table->index('buyer_id');
            $table->index('broker_id');
        });

        // Property inquiries
        Schema::create('property_inquiries', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('property_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('phone')->nullable();
            $table->enum('status', ['new', 'replied', 'scheduled', 'closed'])->default('new');
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            
            $table->index('property_listing_id');
            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_inquiries');
        Schema::dropIfExists('property_sales');
        Schema::dropIfExists('broker_authorizations');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_listings');
    }
};
