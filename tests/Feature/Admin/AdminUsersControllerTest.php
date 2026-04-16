<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsersControllerTest extends TestCase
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

    public function test_admin_can_list_all_users(): void
    {
        User::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_provider_cannot_access_admin_users_endpoint(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden();
    }

    public function test_customer_cannot_access_admin_users_endpoint(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_admin_users_endpoint(): void
    {
        $this->getJson('/api/v1/admin/users')
            ->assertUnauthorized();
    }

    public function test_users_can_be_filtered_by_role(): void
    {
        User::factory()->count(5)->provider()->create();
        User::factory()->count(3)->customer()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users?role=provider');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($u) => $this->assertEquals('provider', $u['role'])
        );
    }

    public function test_users_can_be_filtered_by_status(): void
    {
        User::factory()->count(3)->suspended()->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users?status=suspended');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($u) => $this->assertEquals('suspended', $u['status'])
        );
    }

    public function test_users_can_be_searched_by_email(): void
    {
        User::factory()->create(['email' => 'unique@searchtest.com']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users?search=unique@searchtest.com');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'unique@searchtest.com');
    }

    public function test_users_support_pagination(): void
    {
        User::factory()->count(20)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_user_detail(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'status']]);
    }

    public function test_returns_404_for_nonexistent_user(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users/99999999')
            ->assertNotFound();
    }

    // ==================== UPDATE ====================

    public function test_admin_can_update_user_details(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->admin)
            ->putJson("/api/v1/admin/users/{$user->id}", ['name' => 'New Name']);

        $response->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
    }

    public function test_admin_cannot_set_invalid_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->putJson("/api/v1/admin/users/{$user->id}", ['role' => 'superadmin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    // ==================== SUSPEND ====================

    public function test_admin_can_suspend_a_user(): void
    {
        $user = User::factory()->customer()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$user->id}/suspend", [
                'reason' => 'Violated terms of service',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'suspended']);
    }

    public function test_suspend_requires_reason(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$user->id}/suspend", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_admin_can_unsuspend_a_suspended_user(): void
    {
        $user = User::factory()->suspended()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$user->id}/unsuspend");

        $response->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    // ==================== BAN ====================

    public function test_admin_can_ban_a_user(): void
    {
        $user = User::factory()->customer()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$user->id}/ban", [
                'reason' => 'Fraudulent activity',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'banned');
    }

    public function test_admin_cannot_ban_another_admin(): void
    {
        $anotherAdmin = User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$anotherAdmin->id}/ban", [
                'reason' => 'Attempt to ban admin',
            ])
            ->assertForbidden();
    }

    // ==================== VERIFY ====================

    public function test_admin_can_verify_user_email(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assertNull($user->email_verified_at);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/users/{$user->id}/verify-email")
            ->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    // ==================== DELETE ====================

    public function test_admin_can_soft_delete_user(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/users/{$user->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/users/{$this->admin->id}")
            ->assertForbidden();
    }
}
