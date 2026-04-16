<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderBookingControllerTest extends TestCase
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

    public function test_provider_can_list_bookings_for_their_listings(): void
    {
        Booking::factory()->count(3)->create([
            'listing_id' => $this->listing->id,
            'user_id' => $this->customer->id,
        ]);

        $otherListing = Listing::factory()->create();
        Booking::factory()->count(2)->create(['listing_id' => $otherListing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/bookings');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_provider_cannot_see_bookings_from_other_providers(): void
    {
        $otherListing = Listing::factory()->create();
        Booking::factory()->count(5)->create(['listing_id' => $otherListing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/bookings');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_bookings_can_be_filtered_by_status(): void
    {
        Booking::factory()->pending()->count(2)->create(['listing_id' => $this->listing->id]);
        Booking::factory()->confirmed()->count(3)->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/bookings?status=confirmed');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_customer_cannot_access_provider_bookings_endpoint(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/provider/bookings')
            ->assertForbidden();
    }

    // ==================== SHOW ====================

    public function test_provider_can_view_booking_detail(): void
    {
        $booking = Booking::factory()->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/bookings/{$booking->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonStructure(['data' => ['id', 'status', 'user', 'listing']]);
    }

    public function test_provider_cannot_view_booking_from_unowned_listing(): void
    {
        $otherListing = Listing::factory()->create();
        $booking = Booking::factory()->create(['listing_id' => $otherListing->id]);

        $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/bookings/{$booking->id}")
            ->assertForbidden();
    }

    // ==================== ACCEPT ====================

    public function test_provider_can_accept_pending_booking(): void
    {
        $booking = Booking::factory()->pending()->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/accept");

        $response->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_provider_cannot_accept_already_confirmed_booking(): void
    {
        $booking = Booking::factory()->confirmed()->create(['listing_id' => $this->listing->id]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/accept")
            ->assertUnprocessable();
    }

    public function test_provider_cannot_accept_booking_from_unowned_listing(): void
    {
        $otherListing = Listing::factory()->create();
        $booking = Booking::factory()->pending()->create(['listing_id' => $otherListing->id]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/accept")
            ->assertForbidden();
    }

    // ==================== REJECT ====================

    public function test_provider_can_reject_pending_booking(): void
    {
        $booking = Booking::factory()->pending()->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/reject", [
                'reason' => 'Unavailable on this date',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
    }

    public function test_reject_booking_requires_reason(): void
    {
        $booking = Booking::factory()->pending()->create(['listing_id' => $this->listing->id]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    // ==================== COMPLETE ====================

    public function test_provider_can_complete_confirmed_booking(): void
    {
        $booking = Booking::factory()->confirmed()->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/complete");

        $response->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'completed']);
    }

    public function test_provider_cannot_complete_pending_booking(): void
    {
        $booking = Booking::factory()->pending()->create(['listing_id' => $this->listing->id]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/bookings/{$booking->id}/complete")
            ->assertUnprocessable();
    }

    // ==================== CALENDAR ====================

    public function test_provider_can_view_booking_calendar(): void
    {
        Booking::factory()->confirmed()->count(5)->create(['listing_id' => $this->listing->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/bookings/calendar?month=2026-04');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_calendar_requires_month_parameter(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/bookings/calendar')
            ->assertUnprocessable();
    }
}
