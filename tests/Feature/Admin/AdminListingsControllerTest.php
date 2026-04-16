<?php

namespace Tests\Feature\Admin;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminListingsControllerTest extends TestCase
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

    public function test_admin_can_list_all_listings(): void
    {
        Listing::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/listings');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_provider_cannot_access_admin_listings_endpoint(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/listings')
            ->assertForbidden();
    }

    public function test_listings_can_be_filtered_by_status(): void
    {
        Listing::factory()->count(3)->pending()->create();
        Listing::factory()->count(5)->active()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/listings?status=pending');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($l) => $this->assertEquals('pending', $l['status'])
        );
    }

    public function test_listings_can_be_filtered_by_vertical(): void
    {
        $vertical = \App\Models\Vertical::factory()->create();
        Listing::factory()->count(4)->create(['vertical_id' => $vertical->id]);
        Listing::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/listings?vertical_id={$vertical->id}");

        $response->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_listings_can_be_searched_by_title(): void
    {
        Listing::factory()->create(['title' => 'Unique Searched Listing Title']);
        Listing::factory()->count(5)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/listings?search=Unique Searched');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_listings_support_pagination(): void
    {
        Listing::factory()->count(20)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/listings?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_listing_detail(): void
    {
        $listing = Listing::factory()->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/listings/{$listing->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $listing->id)
            ->assertJsonStructure(['data' => ['id', 'title', 'status', 'user']]);
    }

    // ==================== APPROVE ====================

    public function test_admin_can_approve_pending_listing(): void
    {
        $listing = Listing::factory()->pending()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/approve");

        $response->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'active']);
    }

    public function test_admin_cannot_approve_already_active_listing(): void
    {
        $listing = Listing::factory()->active()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/approve")
            ->assertUnprocessable();
    }

    // ==================== REJECT ====================

    public function test_admin_can_reject_pending_listing(): void
    {
        $listing = Listing::factory()->pending()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/reject", [
                'reason' => 'Listing violates community guidelines',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_reject_listing_requires_reason(): void
    {
        $listing = Listing::factory()->pending()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    // ==================== SUSPEND ====================

    public function test_admin_can_suspend_active_listing(): void
    {
        $listing = Listing::factory()->active()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/suspend", [
                'reason' => 'Reported for misleading content',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'suspended');
    }

    public function test_admin_can_reactivate_suspended_listing(): void
    {
        $listing = Listing::factory()->suspended()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/reactivate");

        $response->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    // ==================== FEATURE ====================

    public function test_admin_can_feature_a_listing(): void
    {
        $listing = Listing::factory()->active()->create(['is_featured' => false]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/feature");

        $response->assertOk()
            ->assertJsonPath('data.is_featured', true);
    }

    public function test_admin_can_unfeature_a_listing(): void
    {
        $listing = Listing::factory()->active()->create(['is_featured' => true]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/listings/{$listing->id}/unfeature");

        $response->assertOk()
            ->assertJsonPath('data.is_featured', false);
    }

    // ==================== DELETE ====================

    public function test_admin_can_delete_a_listing(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/listings/{$listing->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('listings', ['id' => $listing->id]);
    }
}
