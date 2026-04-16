<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\SocialPost;
use App\Models\SocialComment;
use App\Models\SocialMessage;
use App\Models\SocialConversation;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function feed(Request $request)
    {
        $user = $request->user();

        // Get posts from users I follow + my own posts
        $query = SocialPost::query()
            ->where(function ($q) use ($user) {
                $q->whereIn('user_id', $user->following()->pluck('followee_id'))
                  ->orWhere('user_id', $user->id);
            })
            ->with(['user.profile', 'likes', 'comments.user'])
            ->latest();

        $posts = $query->paginate(20);

        return response()->json($posts);
    }

    public function createPost(Request $request)
    {
        $validated = $request->validate([
            'caption' => 'nullable|string|max:2200',
            'media_urls' => 'nullable|array|max:10',
            'media_urls.*' => 'url',
            'post_type' => 'required|in:photo,video,text,carousel',
            'location_name' => 'nullable|string',
            'tagged_users' => 'nullable|array',
            'tagged_users.*' => 'exists:users,id',
        ]);

        $post = SocialPost::create([
            'user_id' => $request->user()->id,
            'caption' => $validated['caption'] ?? null,
            'media_urls' => $validated['media_urls'] ?? null,
            'post_type' => $validated['post_type'],
            'location_name' => $validated['location_name'] ?? null,
            'tagged_users' => $validated['tagged_users'] ?? null,
        ]);

        return response()->json($post->load('user.profile'), 201);
    }

    public function likePost(string $id)
    {
        $post = SocialPost::findOrFail($id);

        $like = $post->likes()->firstOrCreate([
            'user_id' => auth()->id(),
        ]);

        $post->increment('likes_count');

        return response()->json(['message' => 'Post liked']);
    }

    public function commentPost(Request $request, string $id)
    {
        $post = SocialPost::findOrFail($id);

        $validated = $request->validate([
            'content' => 'required|string|max:500',
            'parent_id' => 'nullable|exists:social_comments,id',
        ]);

        $comment = SocialComment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        $post->increment('comments_count');

        return response()->json($comment->load('user.profile'), 201);
    }

    public function myConversations(Request $request)
    {
        $conversations = SocialConversation::where(function ($q) use ($request) {
            $q->where('user1_id', $request->user()->id)
              ->orWhere('user2_id', $request->user()->id);
        })
        ->with(['user1.profile', 'user2.profile', 'lastMessage'])
        ->orderBy('updated_at', 'desc')
        ->paginate(20);

        return response()->json($conversations);
    }

    public function sendMessage(Request $request, string $conversationId)
    {
        $conversation = SocialConversation::findOrFail($conversationId);
        
        // Check if user is premium or conversation is unlocked
        $user = $request->user();
        if (!$user->is_social_premium && !$conversation->is_unlocked) {
            return response()->json([
                'message' => 'Upgrade to Premium (LKR 3,300) to send messages',
                'subscription_required' => true,
            ], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:5000',
            'message_type' => 'required|in:text,image,video,audio',
            'media_url' => 'nullable|url',
        ]);

        $message = SocialMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'content' => $validated['content'],
            'message_type' => $validated['message_type'],
            'media_url' => $validated['media_url'] ?? null,
        ]);

        $conversation->touch();

        return response()->json($message->load('sender.profile'), 201);
    }
}
