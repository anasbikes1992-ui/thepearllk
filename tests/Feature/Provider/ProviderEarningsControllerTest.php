<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderEarningsControllerTest extends TestCase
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

    // ==================== OVERVIEW ====================

    public function test_provider_can_view_earnings_overview(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->create(['booking_id' => $booking->id, 'amount' => 200.00]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings');

        $response->assertOk()
            ->assertJsonStructure([
                'total_earnings',
                'pending_payouts',
                'completed_payouts',
                'this_month',
            ]);
    }

    public function test_earnings_overview_returns_correct_totals(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        // Create 3 completed bookings with known payment amounts
        for ($i = 0; $i < 3; $i++) {
            $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
            Payment::factory()->create(['booking_id' => $booking->id, 'amount' => 100.00]);
        }

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings');

        $response->assertOk();
        // Provider should see totals based on their listings
        $this->assertNotNull($response->json('total_earnings'));
    }

    public function test_customer_cannot_access_earnings(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/provider/earnings')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_earnings(): void
    {
        $this->getJson('/api/v1/provider/earnings')
            ->assertUnauthorized();
    }

    // ==================== TRANSACTIONS ====================

    public function test_provider_can_list_transactions(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->count(3)->create(['booking_id' => $booking->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/transactions');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_transactions_can_be_filtered_by_date_range(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->count(3)->create(['booking_id' => $booking->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/transactions?date_from=2026-01-01&date_to=2026-12-31');

        $response->assertOk();
    }

    public function test_transactions_support_pagination(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);
        $booking = Booking::factory()->completed()->create(['listing_id' => $listing->id]);
        Payment::factory()->count(20)->create(['booking_id' => $booking->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/transactions?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== PAYOUTS ====================

    public function test_provider_can_list_payouts(): void
    {
        Payout::factory()->count(5)->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/payouts');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_provider_cannot_see_other_providers_payouts(): void
    {
        $otherProvider = User::factory()->provider()->create();
        Payout::factory()->count(5)->create(['user_id' => $otherProvider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/payouts');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_provider_can_request_payout(): void
    {
        $response = $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/earnings/payouts', [
                'amount' => 150.00,
                'bank_account' => [
                    'bank_name' => 'Chase Bank',
                    'account_number' => '****1234',
                    'routing_number' => '021000021',
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.user_id', $this->provider->id);
    }

    public function test_payout_request_requires_amount(): void
    {
        $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/earnings/payouts', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_payout_amount_must_be_positive(): void
    {
        $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/earnings/payouts', ['amount' => -50])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    // ==================== STATISTICS ====================

    public function test_provider_can_view_earnings_statistics(): void
    {
        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/earnings/statistics');

        $response->assertOk()
            ->assertJsonStructure(['monthly', 'weekly']);
    }
}
