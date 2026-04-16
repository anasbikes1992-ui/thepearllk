<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Event listings
        Schema::create('event_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('title');
            $table->text('description');
            $table->string('slug')->unique();
            
            // Event details
            $table->enum('event_type', [
                'conference', 'concert', 'sports', 'exhibition', 'festival', 
                'workshop', 'party', 'theater', 'other'
            ]);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone')->default('Asia/Colombo');
            
            // Venue
            $table->string('venue_name');
            $table->string('venue_address');
            $table->geography('venue_location', 'POINT', 4326);
            $table->json('venue_sections')->nullable(); // Seating sections/zones
            $table->integer('total_capacity');
            $table->integer('available_tickets')->default(0);
            
            // Images
            $table->json('photos')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->string('banner_url')->nullable();
            
            // Platform commission (default 8%, admin adjustable)
            $table->decimal('commission_rate', 5, 2)->default(8);
            
            // Status
            $table->enum('status', ['draft', 'pending', 'active', 'cancelled', 'completed'])->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            
            // Stats
            $table->integer('views_count')->default(0);
            $table->integer('tickets_sold')->default(0);
            $table->decimal('total_revenue', 12, 2)->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('organizer_id');
            $table->index('status');
            $table->index('event_type');
            $table->index(['starts_at', 'ends_at']);
        });

        DB::statement('CREATE INDEX event_listings_location_idx ON event_listings USING GIST (venue_location)');
        DB::statement("CREATE INDEX event_listings_search_idx ON event_listings USING gin(to_tsvector('english', title || ' ' || description))");

        // Event ticket types
        Schema::create('event_ticket_types', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('event_listing_id')->constrained()->cascadeOnDelete();
            
            $table->string('name'); // VIP, General Admission, Early Bird, etc.
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('quantity'); // Total available
            $table->integer('quantity_available'); // Remaining
            $table->integer('min_per_order')->default(1);
            $table->integer('max_per_order')->default(10);
            
            // Sale window
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            
            // Seating (optional)
            $table->string('section')->nullable(); // Section A, VIP Area, etc.
            $table->json('seat_map')->nullable(); // Row/seat details
            
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0); // Display order
            
            $table->timestamps();
            
            $table->index('event_listing_id');
        });

        // Event ticket purchases
        Schema::create('event_tickets', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('ticket_number')->unique();
            $table->foreignUuid('event_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('ticket_type_id')->constrained('event_ticket_types')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('organizer_id')->constrained('users')->cascadeOnDelete();
            
            // Ticket details
            $table->string('attendee_name');
            $table->string('attendee_email');
            $table->string('attendee_phone')->nullable();
            
            // Pricing
            $table->decimal('price', 10, 2);
            $table->decimal('commission_amount', 10, 2); // Platform commission
            $table->decimal('organizer_earnings', 10, 2);
            
            // QR code for entry/exit
            $table->string('qr_code')->unique(); // Generated unique code
            $table->string('qr_code_url')->nullable(); // Stored QR image URL
            
            // Entry/Exit scanning (MANDATORY FEATURE)
            $table->timestamp('entry_scanned_at')->nullable();
            $table->foreignUuid('entry_scanned_by')->nullable()->constrained('users'); // Scanner user
            $table->string('entry_device_id')->nullable();
            $table->timestamp('exit_scanned_at')->nullable();
            $table->foreignUuid('exit_scanned_by')->nullable()->constrained('users');
            $table->string('exit_device_id')->nullable();
            $table->integer('scan_count')->default(0); // Anti-duplicate scanning
            
            // Seating (if applicable)
            $table->string('section')->nullable();
            $table->string('row')->nullable();
            $table->string('seat')->nullable();
            
            // Payment
            $table->string('order_id'); // Links multiple tickets in same purchase
            $table->enum('payment_status', ['pending', 'paid', 'refunded'])->default('pending');
            $table->string('payment_id')->nullable();
            
            // Status
            $table->enum('status', ['active', 'used', 'cancelled', 'refunded'])->default('active');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('ticket_number');
            $table->index('qr_code');
            $table->index('event_listing_id');
            $table->index('customer_id');
            $table->index('order_id');
            $table->index('status');
        });

        // QR scan logs (complete database logging)
        Schema::create('qr_scan_logs', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('ticket_id')->constrained('event_tickets')->cascadeOnDelete();
            $table->foreignUuid('event_listing_id')->constrained()->cascadeOnDelete();
            $table->enum('scan_type', ['entry', 'exit', 'invalid', 'duplicate']);
            $table->foreignUuid('scanned_by')->constrained('users');
            $table->string('device_id')->nullable();
            $table->geography('scan_location', 'POINT', 4326)->nullable();
            $table->string('ip_address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('successful')->default(true);
            $table->timestamp('scanned_at');
            $table->timestamps();
            
            $table->index('ticket_id');
            $table->index('event_listing_id');
            $table->index('scan_type');
            $table->index('scanned_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_scan_logs');
        Schema::dropIfExists('event_tickets');
        Schema::dropIfExists('event_ticket_types');
        Schema::dropIfExists('event_listings');
    }
};
