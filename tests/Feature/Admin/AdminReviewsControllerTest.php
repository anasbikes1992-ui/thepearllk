<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReviewsControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->provider = User::factory()->provider()->create();
    }

    private function createReview(array $attributes = []): Review
    {
        $listing = Listing::factory()->create();
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        return Review::factory()->create(array_merge(['listing_id' => $listing->id, 'booking_id' => $booking->id], $attributes));
    }

    // ==================== INDEX ====================

    public function test_admin_can_list_all_reviews(): void
    {
        $this->createReview();
        $this->createReview();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_provider_cannot_access_admin_reviews_endpoint(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/reviews')
            ->assertForbidden();
    }

    public function test_reviews_can_be_filtered_by_flagged_status(): void
    {
        $this->createReview(['is_flagged' => true]);
        $this->createReview(['is_flagged' => true]);
        $this->createReview(['is_flagged' => false]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews?is_flagged=true');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_reviews_can_be_filtered_by_rating(): void
    {
        $this->createReview(['rating' => 1]);
        $this->createReview(['rating' => 1]);
        $this->createReview(['rating' => 5]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews?rating=1');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_reviews_support_pagination(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->createReview();
        }

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_review_detail(): void
    {
        $review = $this->createReview();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/reviews/{$review->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $review->id)
            ->assertJsonStructure(['data' => ['id', 'rating', 'comment', 'listing', 'user']]);
    }

    // ==================== FLAG / UNFLAG ====================

    public function test_admin_can_flag_a_review(): void
    {
        $review = $this->createReview(['is_flagged' => false]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/reviews/{$review->id}/flag", [
                'reason' => 'Contains inappropriate content',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.is_flagged', true);

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'is_flagged' => true]);
    }

    public function test_flag_requires_reason(): void
    {
        $review = $this->createReview();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/reviews/{$review->id}/flag", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_admin_can_unflag_a_review(): void
    {
        $review = $this->createReview([
            'is_flagged' => true,
            'flag_reason' => 'Spam content',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/reviews/{$review->id}/unflag");

        $response->assertOk()
            ->assertJsonPath('data.is_flagged', false);

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'is_flagged' => false]);
    }

    // ==================== APPROVE ====================

    public function test_admin_can_approve_flagged_review(): void
    {
        $review = $this->createReview(['is_flagged' => true]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/reviews/{$review->id}/approve");

        $response->assertOk()
            ->assertJsonPath('data.is_flagged', false);
    }

    // ==================== DELETE ====================

    public function test_admin_can_delete_a_review(): void
    {
        $review = $this->createReview();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/reviews/{$review->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('reviews', ['id' => $review->id]);
    }

    // ==================== STATISTICS ====================

    public function test_admin_can_view_review_statistics(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->createReview();
        }

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews/statistics');

        $response->assertOk()
            ->assertJsonStructure([
                'total_reviews',
                'average_rating',
                'flagged_count',
                'rating_distribution',
            ]);
    }

    public function test_review_statistics_rating_distribution_is_complete(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/reviews/statistics');

        $response->assertOk();
        $distribution = $response->json('rating_distribution');

        foreach (range(1, 5) as $rating) {
            $this->assertArrayHasKey((string) $rating, $distribution);
        }
    }
}
