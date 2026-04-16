<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingsControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $provider;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->provider = User::factory()->provider()->create();
        $this->customer = User::factory()->customer()->create();
    }

    // ==================== INDEX ====================

    public function test_admin_can_list_all_bookings(): void
    {
        Booking::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/bookings');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_provider_cannot_access_admin_bookings_endpoint(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/bookings')
            ->assertForbidden();
    }

    public function test_bookings_can_be_filtered_by_status(): void
    {
        Booking::factory()->count(4)->disputed()->create();
        Booking::factory()->count(3)->completed()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/bookings?status=disputed');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($b) => $this->assertEquals('disputed', $b['status'])
        );
    }

    public function test_bookings_can_be_searched_by_booking_number(): void
    {
        $booking = Booking::factory()->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/bookings?search={$booking->booking_number}");

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_bookings_can_be_filtered_by_date_range(): void
    {
        Booking::factory()->count(5)->create(['created_at' => now()->subDays(5)]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/bookings?date_from=' . now()->subDays(10)->toDateString() . '&date_to=' . now()->toDateString());

        $response->assertOk();
    }

    public function test_bookings_support_pagination(): void
    {
        Booking::factory()->count(20)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/bookings?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_booking_detail(): void
    {
        $booking = Booking::factory()->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/bookings/{$booking->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonStructure(['data' => ['id', 'status', 'user', 'listing', 'total_amount']]);
    }

    // ==================== CANCEL ====================

    public function test_admin_can_cancel_a_booking(): void
    {
        $booking = Booking::factory()->confirmed()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/cancel", [
                'reason' => 'Cancelled by admin due to policy violation',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_cancel_booking_requires_reason(): void
    {
        $booking = Booking::factory()->confirmed()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/cancel", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_admin_cannot_cancel_completed_booking(): void
    {
        $booking = Booking::factory()->completed()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/cancel", ['reason' => 'Test'])
            ->assertUnprocessable();
    }

    // ==================== REFUND ====================

    public function test_admin_can_issue_refund_for_booking(): void
    {
        $booking = Booking::factory()->completed()->create();
        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/refund", [
                'amount' => $payment->amount,
                'reason' => 'Customer complained about service quality',
            ]);

        $response->assertOk();
    }

    public function test_refund_amount_cannot_exceed_payment_amount(): void
    {
        $booking = Booking::factory()->completed()->create();
        Payment::factory()->create([
            'booking_id' => $booking->id,
            'amount' => 100.00,
            'status' => 'completed',
        ]);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/refund", [
                'amount' => 200.00,
                'reason' => 'Exceeds payment',
            ])
            ->assertUnprocessable();
    }

    // ==================== DISPUTE ====================

    public function test_admin_can_resolve_disputed_booking_in_favor_of_customer(): void
    {
        $booking = Booking::factory()->disputed()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/resolve-dispute", [
                'resolution' => 'favor_customer',
                'notes' => 'Evidence supported customer claim',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_admin_can_resolve_disputed_booking_in_favor_of_provider(): void
    {
        $booking = Booking::factory()->disputed()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/resolve-dispute", [
                'resolution' => 'favor_provider',
                'notes' => 'Service was rendered as described',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_resolve_dispute_requires_valid_resolution_value(): void
    {
        $booking = Booking::factory()->disputed()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/resolve-dispute", [
                'resolution' => 'invalid_resolution',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['resolution']);
    }

    // ==================== STATISTICS ====================

    public function test_admin_can_view_booking_statistics(): void
    {
        Booking::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/bookings/statistics');

        $response->assertOk()
            ->assertJsonStructure([
                'total',
                'by_status',
                'this_month',
                'revenue',
            ]);
    }
}
