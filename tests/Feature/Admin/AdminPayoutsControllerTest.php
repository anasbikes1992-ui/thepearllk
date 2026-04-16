<?php

namespace Tests\Feature\Admin;

use App\Models\Payout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPayoutsControllerTest extends TestCase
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

    // ==================== INDEX ====================

    public function test_admin_can_list_all_payouts(): void
    {
        Payout::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/payouts');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_provider_cannot_access_admin_payouts_endpoint(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/payouts')
            ->assertForbidden();
    }

    public function test_payouts_can_be_filtered_by_status(): void
    {
        Payout::factory()->count(3)->pending()->create();
        Payout::factory()->count(5)->completed()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/payouts?status=pending');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($p) => $this->assertEquals('pending', $p['status'])
        );
    }

    public function test_payouts_can_be_filtered_by_provider(): void
    {
        Payout::factory()->count(4)->create(['user_id' => $this->provider->id]);
        Payout::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/payouts?user_id={$this->provider->id}");

        $response->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_payouts_support_pagination(): void
    {
        Payout::factory()->count(20)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/payouts?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_payout_detail(): void
    {
        $payout = Payout::factory()->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/payouts/{$payout->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $payout->id)
            ->assertJsonStructure(['data' => ['id', 'amount', 'status', 'user']]);
    }

    // ==================== APPROVE ====================

    public function test_admin_can_approve_pending_payout(): void
    {
        $payout = Payout::factory()->pending()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/approve");

        $response->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('payouts', ['id' => $payout->id, 'status' => 'approved']);
    }

    public function test_admin_cannot_approve_completed_payout(): void
    {
        $payout = Payout::factory()->completed()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/approve")
            ->assertUnprocessable();
    }

    // ==================== REJECT ====================

    public function test_admin_can_reject_pending_payout(): void
    {
        $payout = Payout::factory()->pending()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/reject", [
                'reason' => 'Insufficient account verification',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('payouts', ['id' => $payout->id, 'status' => 'rejected']);
    }

    public function test_reject_payout_requires_reason(): void
    {
        $payout = Payout::factory()->pending()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_admin_cannot_reject_completed_payout(): void
    {
        $payout = Payout::factory()->completed()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/reject", ['reason' => 'Test'])
            ->assertUnprocessable();
    }

    // ==================== PROCESS ====================

    public function test_admin_can_mark_approved_payout_as_processing(): void
    {
        $payout = Payout::factory()->approved()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/process");

        $response->assertOk()
            ->assertJsonPath('data.status', 'processing');
    }

    public function test_admin_can_mark_processing_payout_as_completed(): void
    {
        $payout = Payout::factory()->processing()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/complete", [
                'transaction_id' => 'TXN-' . uniqid(),
                'paid_at' => now()->toIso8601String(),
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_complete_payout_requires_transaction_id(): void
    {
        $payout = Payout::factory()->processing()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/complete", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['transaction_id']);
    }

    // ==================== STATISTICS ====================

    public function test_admin_can_view_payout_statistics(): void
    {
        Payout::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/payouts/statistics');

        $response->assertOk()
            ->assertJsonStructure([
                'total_payouts',
                'total_amount',
                'pending_amount',
                'completed_amount',
                'by_status',
            ]);
    }
}
