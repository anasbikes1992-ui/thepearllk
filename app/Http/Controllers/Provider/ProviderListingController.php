<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProviderListingController extends Controller
{
    /**
     * Get all listings for authenticated provider
     */
    public function index(Request $request)
    {
        $query = Listing::where('user_id', $request->user()->id)
            ->with(['category', 'vertical', 'media', 'reviews']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $listings = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $listings,
            'stats' => [
                'total' => Listing::where('user_id', $request->user()->id)->count(),
                'active' => Listing::where('user_id', $request->user()->id)->where('status', 'active')->count(),
                'pending' => Listing::where('user_id', $request->user()->id)->where('status', 'pending')->count(),
                'suspended' => Listing::where('user_id', $request->user()->id)->where('status', 'suspended')->count(),
            ],
        ]);
    }

    /**
     * Get single listing
     */
    public function show($id)
    {
        $listing = Listing::where('id', $id)
            ->where('user_id', auth()->id())
            ->with(['category', 'vertical', 'media', 'reviews.user', 'amenities', 'availability'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $listing,
        ]);
    }

    /**
     * Create new listing
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vertical_id' => 'required|exists:verticals,id',
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'location' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'max_guests' => 'nullable|integer|min:1',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'images' => 'nullable|array',
            'images.*' => 'image|max:5120', // 5MB max
            'amenities' => 'nullable|array',
            'amenities.*' => 'exists:amenities,id',
            'availability' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        DB::beginTransaction();
        try {
            // Create listing
            $listing = Listing::create([
                'user_id' => $request->user()->id,
                'vertical_id' => $validated['vertical_id'],
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'slug' => Str::slug($validated['title']) . '-' . Str::random(6),
                'description' => $validated['description'],
                'price' => $validated['price'],
                'location' => $validated['location'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'max_guests' => $validated['max_guests'] ?? null,
                'bedrooms' => $validated['bedrooms'] ?? null,
                'bathrooms' => $validated['bathrooms'] ?? null,
                'metadata' => $validated['metadata'] ?? [],
                'status' => 'pending', // Requires admin approval
                'is_featured' => false,
            ]);

            // Handle image uploads
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('listings/' . $listing->id, 'public');
                    $listing->media()->create([
                        'type' => 'image',
                        'url' => Storage::url($path),
                        'path' => $path,
                        'order' => $index,
                    ]);
                }
            }

            // Attach amenities
            if (!empty($validated['amenities'])) {
                $listing->amenities()->attach($validated['amenities']);
            }

            // Create availability records
            if (!empty($validated['availability'])) {
                foreach ($validated['availability'] as $slot) {
                    $listing->availability()->create($slot);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Listing created successfully and pending approval',
                'data' => $listing->load(['category', 'vertical', 'media']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create listing',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update listing
     */
    public function update(Request $request, $id)
    {
        $listing = Listing::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'location' => 'sometimes|string',
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
            'max_guests' => 'nullable|integer|min:1',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'images' => 'nullable|array',
            'images.*' => 'image|max:5120',
            'amenities' => 'nullable|array',
            'amenities.*' => 'exists:amenities,id',
            'metadata' => 'nullable|array',
        ]);

        DB::beginTransaction();
        try {
            // Update basic fields
            $updateData = array_intersect_key($validated, array_flip([
                'category_id', 'title', 'description', 'price', 'location',
                'latitude', 'longitude', 'max_guests', 'bedrooms', 'bathrooms', 'metadata'
            ]));

            if (isset($validated['title'])) {
                $updateData['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
            }

            $listing->update($updateData);

            // Handle new image uploads
            if ($request->hasFile('images')) {
                $currentImageCount = $listing->media()->count();
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('listings/' . $listing->id, 'public');
                    $listing->media()->create([
                        'type' => 'image',
                        'url' => Storage::url($path),
                        'path' => $path,
                        'order' => $currentImageCount + $index,
                    ]);
                }
            }

            // Update amenities
            if (isset($validated['amenities'])) {
                $listing->amenities()->sync($validated['amenities']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Listing updated successfully',
                'data' => $listing->load(['category', 'vertical', 'media', 'amenities']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update listing',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete listing
     */
    public function destroy($id)
    {
        $listing = Listing::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        // Check if listing has active bookings
        $activeBookings = $listing->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        if ($activeBookings > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete listing with active bookings',
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Delete media files
            foreach ($listing->media as $media) {
                if ($media->path) {
                    Storage::disk('public')->delete($media->path);
                }
                $media->delete();
            }

            // Soft delete listing
            $listing->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Listing deleted successfully',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete listing',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle listing active status
     */
    public function toggleStatus($id)
    {
        $listing = Listing::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($listing->status === 'suspended') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot activate suspended listing. Contact admin.',
            ], 403);
        }

        $newStatus = $listing->status === 'active' ? 'inactive' : 'active';
        $listing->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'message' => "Listing {$newStatus}",
            'data' => $listing,
        ]);
    }

    /**
     * Get listing statistics
     */
    public function statistics($id)
    {
        $listing = Listing::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $stats = [
            'views' => $listing->views_count ?? 0,
            'bookings' => [
                'total' => $listing->bookings()->count(),
                'completed' => $listing->bookings()->where('status', 'completed')->count(),
                'pending' => $listing->bookings()->where('status', 'pending')->count(),
                'confirmed' => $listing->bookings()->where('status', 'confirmed')->count(),
                'cancelled' => $listing->bookings()->where('status', 'cancelled')->count(),
            ],
            'revenue' => [
                'total' => $listing->bookings()->where('status', 'completed')->sum('total_amount'),
                'this_month' => $listing->bookings()
                    ->where('status', 'completed')
                    ->whereMonth('created_at', now()->month)
                    ->sum('total_amount'),
                'last_month' => $listing->bookings()
                    ->where('status', 'completed')
                    ->whereMonth('created_at', now()->subMonth()->month)
                    ->sum('total_amount'),
            ],
            'reviews' => [
                'count' => $listing->reviews()->count(),
                'average_rating' => round($listing->reviews()->avg('rating'), 2),
                'rating_distribution' => [
                    5 => $listing->reviews()->where('rating', 5)->count(),
                    4 => $listing->reviews()->where('rating', 4)->count(),
                    3 => $listing->reviews()->where('rating', 3)->count(),
                    2 => $listing->reviews()->where('rating', 2)->count(),
                    1 => $listing->reviews()->where('rating', 1)->count(),
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Delete listing media
     */
    public function deleteMedia($listingId, $mediaId)
    {
        $listing = Listing::where('id', $listingId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $media = $listing->media()->findOrFail($mediaId);

        if ($media->path) {
            Storage::disk('public')->delete($media->path);
        }

        $media->delete();

        return response()->json([
            'success' => true,
            'message' => 'Media deleted successfully',
        ]);
    }
}
