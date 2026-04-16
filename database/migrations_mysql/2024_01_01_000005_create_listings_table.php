<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('user_id', 36);
            $table->char('vertical_id', 36);
            $table->char('category_id', 36);
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('price_unit')->nullable();
            $table->string('location')->nullable();
            $table->float('latitude')->nullable();
            $table->float('longitude')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country', 3)->nullable();
            $table->string('postal_code')->nullable();
            $table->enum('status', ['active', 'pending', 'draft', 'suspended'])->default('active');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->integer('min_booking_hours')->nullable();
            $table->integer('max_booking_hours')->nullable();
            $table->string('cancellation_policy')->nullable();
            $table->boolean('instant_booking')->default(false);
            $table->integer('views_count')->default(0);
            $table->integer('bookings_count')->default(0);
            $table->float('rating')->default(0);
            $table->integer('reviews_count')->default(0);
            $table->timestamp('suspended_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('vertical_id')->references('id')->on('verticals')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->index('user_id');
            $table->index('vertical_id');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
