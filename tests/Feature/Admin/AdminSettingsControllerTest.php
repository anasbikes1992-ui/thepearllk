<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsControllerTest extends TestCase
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

    public function test_admin_can_list_all_settings(): void
    {
        Setting::factory()->count(5)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/settings');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_provider_cannot_access_admin_settings(): void
    {
        $this->actingAs($this->provider)
            ->getJson('/api/v1/admin/settings')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_admin_settings(): void
    {
        $this->getJson('/api/v1/admin/settings')
            ->assertUnauthorized();
    }

    public function test_settings_can_be_filtered_by_category(): void
    {
        Setting::factory()->count(3)->create(['category' => 'general']);
        Setting::factory()->count(2)->create(['category' => 'payment']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/settings?category=general');

        $response->assertOk();
        collect($response->json('data'))->each(
            fn($s) => $this->assertEquals('general', $s['category'])
        );
    }

    // ==================== SHOW ====================

    public function test_admin_can_view_single_setting(): void
    {
        $setting = Setting::factory()->create(['key' => 'commission_rate', 'value' => '20']);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/settings/{$setting->id}");

        $response->assertOk()
            ->assertJsonPath('data.key', 'commission_rate');
    }

    // ==================== UPDATE ====================

    public function test_admin_can_update_a_setting(): void
    {
        $setting = Setting::factory()->create(['key' => 'commission_rate', 'value' => '20']);

        $response = $this->actingAs($this->admin)
            ->putJson("/api/v1/admin/settings/{$setting->id}", ['value' => '25']);

        $response->assertOk()
            ->assertJsonPath('data.value', '25');

        $this->assertDatabaseHas('settings', ['id' => $setting->id, 'value' => '25']);
    }

    public function test_update_setting_requires_value(): void
    {
        $setting = Setting::factory()->create();

        $this->actingAs($this->admin)
            ->putJson("/api/v1/admin/settings/{$setting->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }

    // ==================== BATCH UPDATE ====================

    public function test_admin_can_batch_update_settings(): void
    {
        $setting1 = Setting::factory()->create(['key' => 'site_name', 'value' => 'Old Name']);
        $setting2 = Setting::factory()->create(['key' => 'commission_rate', 'value' => '20']);

        $response = $this->actingAs($this->admin)
            ->putJson('/api/v1/admin/settings/batch', [
                'settings' => [
                    ['id' => $setting1->id, 'value' => 'PearlHub Pro'],
                    ['id' => $setting2->id, 'value' => '15'],
                ],
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('settings', ['id' => $setting1->id, 'value' => 'PearlHub Pro']);
        $this->assertDatabaseHas('settings', ['id' => $setting2->id, 'value' => '15']);
    }

    public function test_batch_update_requires_settings_array(): void
    {
        $this->actingAs($this->admin)
            ->putJson('/api/v1/admin/settings/batch', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings']);
    }

    public function test_batch_update_validates_each_setting_id_exists(): void
    {
        $this->actingAs($this->admin)
            ->putJson('/api/v1/admin/settings/batch', [
                'settings' => [['id' => 99999, 'value' => 'test']],
            ])
            ->assertUnprocessable();
    }

    // ==================== BY KEY ====================

    public function test_admin_can_get_setting_by_key(): void
    {
        Setting::factory()->create(['key' => 'commission_rate', 'value' => '20']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/settings/key/commission_rate');

        $response->assertOk()
            ->assertJsonPath('data.key', 'commission_rate')
            ->assertJsonPath('data.value', '20');
    }

    public function test_returns_404_for_nonexistent_setting_key(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/settings/key/nonexistent_key')
            ->assertNotFound();
    }

    // ==================== RESET ====================

    public function test_admin_can_reset_setting_to_default(): void
    {
        $setting = Setting::factory()->create(['key' => 'commission_rate', 'value' => '50', 'default_value' => '20']);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/settings/{$setting->id}/reset");

        $response->assertOk()
            ->assertJsonPath('data.value', '20');

        $this->assertDatabaseHas('settings', ['id' => $setting->id, 'value' => '20']);
    }

    // ==================== CACHE ====================

    public function test_admin_can_flush_settings_cache(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/settings/cache/flush');

        $response->assertOk()
            ->assertJsonPath('message', fn($m) => str_contains($m, 'flush') || str_contains($m, 'cleared'));
    }

    // ==================== STORE ====================

    public function test_admin_can_create_a_new_setting(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/settings', [
                'key' => 'new_custom_setting',
                'value' => 'enabled',
                'category' => 'features',
                'type' => 'boolean',
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('settings', ['key' => 'new_custom_setting']);
    }

    public function test_setting_key_must_be_unique(): void
    {
        Setting::factory()->create(['key' => 'existing_key']);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/settings', [
                'key' => 'existing_key',
                'value' => 'test',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['key']);
    }
}
