<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $customer;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = User::factory()->provider()->create();
        $this->customer = User::factory()->customer()->create();
        $this->listing = Listing::factory()->create(['user_id' => $this->provider->id]);
    }

    // ==================== INDEX ====================

    public function test_provider_can_list_reviews_for_own_listings(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        Review::factory()->count(3)->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
        ]);

        $otherListing = Listing::factory()->create();
        $otherBooking = Booking::factory()->completed()->create(['listing_id' => $otherListing->id]);
        Review::factory()->count(2)->create([
            'listing_id' => $otherListing->id,
            'booking_id' => $otherBooking->id,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_provider_cannot_see_reviews_from_other_providers(): void
    {
        $otherListing = Listing::factory()->create();
        $otherBooking = Booking::factory()->completed()->create(['listing_id' => $otherListing->id]);
        Review::factory()->count(5)->create([
            'listing_id' => $otherListing->id,
            'booking_id' => $otherBooking->id,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_reviews_can_be_filtered_by_rating(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);

        Review::factory()->count(3)->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
            'rating' => 5,
        ]);

        Review::factory()->count(2)->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
            'rating' => 2,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews?rating=5');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_reviews_can_be_filtered_by_listing(): void
    {
        $anotherListing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $booking1 = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        $booking2 = Booking::factory()->completed()->create(['listing_id' => $anotherListing->id]);

        Review::factory()->count(2)->create(['listing_id' => $this->listing->id, 'booking_id' => $booking1->id]);
        Review::factory()->count(4)->create(['listing_id' => $anotherListing->id, 'booking_id' => $booking2->id]);

        $response = $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/reviews?listing_id={$anotherListing->id}");

        $response->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_reviews_support_pagination(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        Review::factory()->count(15)->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5);
    }

    public function test_customer_cannot_access_provider_reviews_endpoint(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/provider/reviews')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_provider_reviews_endpoint(): void
    {
        $this->getJson('/api/v1/provider/reviews')
            ->assertUnauthorized();
    }

    // ==================== RESPOND ====================

    public function test_provider_can_respond_to_review(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        $review = Review::factory()->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
            'response' => null,
        ]);

        $response = $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/reviews/{$review->id}/respond", [
                'response' => 'Thank you for your kind review! We hope to see you again.',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.response', 'Thank you for your kind review! We hope to see you again.');

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'response' => 'Thank you for your kind review! We hope to see you again.',
        ]);
    }

    public function test_provider_cannot_respond_to_review_twice(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        $review = Review::factory()->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
            'response' => 'Already responded!',
            'responded_at' => now(),
        ]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/reviews/{$review->id}/respond", [
                'response' => 'Trying to respond again',
            ])
            ->assertUnprocessable();
    }

    public function test_respond_requires_response_text(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        $review = Review::factory()->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
        ]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/reviews/{$review->id}/respond", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['response']);
    }

    public function test_provider_cannot_respond_to_review_from_other_providers_listing(): void
    {
        $otherListing = Listing::factory()->create();
        $booking = Booking::factory()->completed()->create(['listing_id' => $otherListing->id]);
        $review = Review::factory()->create([
            'listing_id' => $otherListing->id,
            'booking_id' => $booking->id,
        ]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/reviews/{$review->id}/respond", [
                'response' => 'Unauthorized response attempt',
            ])
            ->assertForbidden();
    }

    // ==================== STATISTICS ====================

    public function test_provider_can_view_review_statistics(): void
    {
        $booking = Booking::factory()->completed()->create(['listing_id' => $this->listing->id]);
        Review::factory()->count(5)->create([
            'listing_id' => $this->listing->id,
            'booking_id' => $booking->id,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews/statistics');

        $response->assertOk()
            ->assertJsonStructure([
                'total_reviews',
                'average_rating',
                'rating_distribution',
                'response_rate',
            ]);
    }

    public function test_review_statistics_rating_distribution_has_all_ratings(): void
    {
        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/reviews/statistics');

        $response->assertOk();
        $distribution = $response->json('rating_distribution');

        $this->assertArrayHasKey('1', $distribution);
        $this->assertArrayHasKey('5', $distribution);
    }
}
