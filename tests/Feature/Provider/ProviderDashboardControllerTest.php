<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = User::factory()->provider()->create();
        $this->customer = User::factory()->customer()->create();
    }

    // ==================== STATS ====================

    public function test_provider_can_view_dashboard_stats(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        Booking::factory()->count(5)->completed()->create(['listing_id' => $listing->id]);
        Booking::factory()->count(2)->pending()->create(['listing_id' => $listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/stats');

        $response->assertOk()
            ->assertJsonStructure([
                'total_listings',
                'total_bookings',
                'pending_bookings',
                'total_earnings',
                'average_rating',
                'total_reviews',
            ]);
    }

    public function test_dashboard_stats_reflect_correct_listing_count(): void
    {
        Listing::factory()->count(5)->create(['user_id' => $this->provider->id]);
        Listing::factory()->count(3)->create(); // Other providers

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/stats');

        $response->assertOk()
            ->assertJsonPath('total_listings', 5);
    }

    public function test_dashboard_stats_reflect_correct_pending_bookings(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        Booking::factory()->count(4)->pending()->create(['listing_id' => $listing->id]);
        Booking::factory()->count(2)->confirmed()->create(['listing_id' => $listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/stats');

        $response->assertOk()
            ->assertJsonPath('pending_bookings', 4);
    }

    public function test_customer_cannot_access_provider_dashboard(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/provider/dashboard/stats')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_provider_dashboard(): void
    {
        $this->getJson('/api/v1/provider/dashboard/stats')
            ->assertUnauthorized();
    }

    // ==================== PERFORMANCE ====================

    public function test_provider_can_view_performance_metrics(): void
    {
        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/performance');

        $response->assertOk()
            ->assertJsonStructure([
                'response_rate',
                'acceptance_rate',
                'completion_rate',
                'average_rating',
            ]);
    }

    public function test_performance_metrics_are_numeric(): void
    {
        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/performance');

        $response->assertOk();
        $data = $response->json();

        $this->assertIsNumeric($data['response_rate']);
        $this->assertIsNumeric($data['acceptance_rate']);
        $this->assertIsNumeric($data['completion_rate']);
    }

    // ==================== CHART DATA ====================

    public function test_provider_can_view_earnings_chart_data(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->create(['booking_id' => $booking->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/charts/earnings?period=monthly');

        $response->assertOk()
            ->assertJsonStructure(['labels', 'data']);
    }

    public function test_provider_can_view_bookings_chart_data(): void
    {
        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/charts/bookings?period=weekly');

        $response->assertOk()
            ->assertJsonStructure(['labels', 'data']);
    }

    public function test_chart_data_requires_valid_period(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/charts/earnings?period=invalid')
            ->assertUnprocessable();
    }

    // ==================== RECENT ACTIVITY ====================

    public function test_provider_can_view_recent_bookings(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        Booking::factory()->count(10)->create(['listing_id' => $listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/recent-bookings');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_provider_can_view_recent_reviews(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Review::factory()->count(5)->create([
            'listing_id' => $listing->id,
            'booking_id' => $booking->id,
        ]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/dashboard/recent-reviews');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }
}
