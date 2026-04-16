<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnalyticsControllerTest extends TestCase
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

    // ==================== OVERVIEW ====================

    public function test_admin_can_view_analytics_overview(): void
    {
        User::factory()->count(10)->create();
        Listing::factory()->count(5)->create();
        Booking::factory()->count(8)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/overview');

        $response->assertOk()
            ->assertJsonStructure([
                'total_users',
                'total_providers',
                'total_listings',
                'total_bookings',
                'total_revenue',
                'this_month',
            ]);
    }

    public function test_provider_cannot_access_admin_analytics(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/analytics/overview')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_admin_analytics(): void
    {
        $this->getJson('/api/v1/admin/analytics/overview')
            ->assertUnauthorized();
    }

    public function test_overview_returns_numeric_values(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/overview');

        $response->assertOk();
        $data = $response->json();

        $this->assertIsNumeric($data['total_users']);
        $this->assertIsNumeric($data['total_listings']);
        $this->assertIsNumeric($data['total_bookings']);
    }

    // ==================== REVENUE ====================

    public function test_admin_can_view_revenue_analytics(): void
    {
        $listing = Listing::factory()->create();
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->count(5)->create(['booking_id' => $booking->id]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/revenue?period=monthly');

        $response->assertOk()
            ->assertJsonStructure(['labels', 'data', 'total']);
    }

    public function test_revenue_analytics_supports_weekly_period(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/revenue?period=weekly');

        $response->assertOk()
            ->assertJsonStructure(['labels', 'data', 'total']);
    }

    public function test_revenue_analytics_supports_yearly_period(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/revenue?period=yearly');

        $response->assertOk()
            ->assertJsonStructure(['labels', 'data', 'total']);
    }

    public function test_revenue_analytics_requires_valid_period(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/revenue?period=invalid')
            ->assertUnprocessable();
    }

    // ==================== USERS ====================

    public function test_admin_can_view_user_growth_analytics(): void
    {
        User::factory()->count(20)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/users?period=monthly');

        $response->assertOk()
            ->assertJsonStructure([
                'labels',
                'customers',
                'providers',
                'total_growth',
            ]);
    }

    public function test_user_analytics_includes_role_breakdown(): void
    {
        User::factory()->count(10)->customer()->create();
        User::factory()->count(5)->provider()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/users?period=monthly');

        $response->assertOk();
        $this->assertNotNull($response->json('customers'));
        $this->assertNotNull($response->json('providers'));
    }

    // ==================== BOOKINGS ====================

    public function test_admin_can_view_bookings_analytics(): void
    {
        Booking::factory()->count(15)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/bookings?period=monthly');

        $response->assertOk()
            ->assertJsonStructure([
                'labels',
                'data',
                'by_status',
            ]);
    }

    public function test_bookings_analytics_includes_status_breakdown(): void
    {
        Booking::factory()->completed()->count(5)->create();
        Booking::factory()->cancelled()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/bookings?period=monthly');

        $response->assertOk();
        $byStatus = $response->json('by_status');
        $this->assertIsArray($byStatus);
    }

    // ==================== LISTINGS ====================

    public function test_admin_can_view_listings_analytics(): void
    {
        Listing::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/listings');

        $response->assertOk()
            ->assertJsonStructure([
                'total_active',
                'total_pending',
                'total_suspended',
                'by_vertical',
            ]);
    }

    // ==================== EXPORT ====================

    public function test_admin_can_export_analytics_as_csv(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/export?type=revenue&format=csv&period=monthly');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_export_requires_valid_type(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/export?type=invalid&format=csv')
            ->assertUnprocessable();
    }

    public function test_export_requires_valid_format(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics/export?type=revenue&format=docx')
            ->assertUnprocessable();
    }
}
