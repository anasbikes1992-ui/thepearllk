<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Social posts (Instagram-style feed)
        Schema::create('social_posts', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->text('caption')->nullable();
            $table->json('media')->nullable(); // Array of photo/video URLs
            $table->enum('media_type', ['photo', 'video', 'carousel'])->default('photo');
            $table->geography('location', 'POINT', 4326)->nullable();
            $table->string('location_name')->nullable();
            
            // Privacy
            $table->enum('visibility', ['public', 'followers', 'private'])->default('public');
            
            // Engagement
            $table->integer('likes_count')->default(0);
            $table->integer('comments_count')->default(0);
            $table->integer('shares_count')->default(0);
            $table->integer('views_count')->default(0);
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('published_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('user_id');
            $table->index('visibility');
            $table->index(['created_at', 'is_active']);
        });

        DB::statement('CREATE INDEX social_posts_location_idx ON social_posts USING GIST (location)');

        // Social post likes
        Schema::create('social_post_likes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('post_id')->constrained('social_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            $table->unique(['post_id', 'user_id']);
            $table->index('post_id');
            $table->index('user_id');
        });

        // Social comments
        Schema::create('social_comments', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('post_id')->constrained('social_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_id')->nullable()->constrained('social_comments')->cascadeOnDelete(); // For replies
            
            $table->text('comment');
            $table->integer('likes_count')->default(0);
            $table->integer('replies_count')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('post_id');
            $table->index('user_id');
            $table->index('parent_id');
        });

        // Social comment likes
        Schema::create('social_comment_likes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('comment_id')->constrained('social_comments')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            $table->unique(['comment_id', 'user_id']);
        });

        // Followers (social graph)
        Schema::create('social_followers', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('follower_id')->constrained('users')->cascadeOnDelete(); // Who follows
            $table->foreignUuid('following_id')->constrained('users')->cascadeOnDelete(); // Who is followed
            $table->timestamps();
            
            $table->unique(['follower_id', 'following_id']);
            $table->index('follower_id');
            $table->index('following_id');
        });

        // Stories (24h expiring content)
        Schema::create('social_stories', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            
            $table->string('media_url');
            $table->enum('media_type', ['photo', 'video'])->default('photo');
            $table->text('caption')->nullable();
            
            $table->integer('views_count')->default(0);
            $table->timestamp('expires_at');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index(['expires_at', 'is_active']);
        });

        // Story views
        Schema::create('social_story_views', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('story_id')->constrained('social_stories')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');
            $table->timestamps();
            
            $table->unique(['story_id', 'user_id']);
        });

        // Conversations (private messages - PREMIUM FEATURE LKR 3,300/month)
        Schema::create('social_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('user_one_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('user_two_id')->constrained('users')->cascadeOnDelete();
            
            // Premium unlock (MANDATORY FEATURE)
            $table->boolean('unlocked_by_user_one')->default(false); // Has user_one paid to unlock?
            $table->boolean('unlocked_by_user_two')->default(false); // Has user_two paid to unlock?
            $table->timestamp('unlocked_at')->nullable();
            
            // Last message
            $table->timestamp('last_message_at')->nullable();
            $table->text('last_message_preview')->nullable();
            
            $table->timestamps();
            
            $table->unique(['user_one_id', 'user_two_id']);
            $table->index('user_one_id');
            $table->index('user_two_id');
        });

        // Messages
        Schema::create('social_messages', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('conversation_id')->constrained('social_conversations')->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('recipient_id')->constrained('users')->cascadeOnDelete();
            
            $table->text('message')->nullable();
            $table->string('media_url')->nullable();
            $table->enum('media_type', ['photo', 'video', 'audio', 'document'])->nullable();
            
            // Status
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_deleted')->default(false);
            
            $table->timestamps();
            
            $table->index('conversation_id');
            $table->index('sender_id');
            $table->index(['conversation_id', 'created_at']);
        });

        // Blocked users
        Schema::create('social_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->foreignUuid('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            
            $table->unique(['blocker_id', 'blocked_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_blocks');
        Schema::dropIfExists('social_messages');
        Schema::dropIfExists('social_conversations');
        Schema::dropIfExists('social_story_views');
        Schema::dropIfExists('social_stories');
        Schema::dropIfExists('social_followers');
        Schema::dropIfExists('social_comment_likes');
        Schema::dropIfExists('social_comments');
        Schema::dropIfExists('social_post_likes');
        Schema::dropIfExists('social_posts');
    }
};
