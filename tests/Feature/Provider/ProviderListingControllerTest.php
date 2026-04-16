<?php

namespace Tests\Feature\Provider;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProviderListingControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $otherProvider;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = User::factory()->provider()->create();
        $this->otherProvider = User::factory()->provider()->create();
        $this->customer = User::factory()->customer()->create();
    }

    // ==================== INDEX ====================

    public function test_provider_can_list_own_listings(): void
    {
        Listing::factory()->count(3)->create(['user_id' => $this->provider->id]);
        Listing::factory()->count(2)->create(['user_id' => $this->otherProvider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/listings');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_provider_cannot_see_other_providers_listings(): void
    {
        Listing::factory()->count(5)->create(['user_id' => $this->otherProvider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/listings');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_customer_cannot_access_provider_listings(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/api/v1/provider/listings')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_provider_listings(): void
    {
        $this->getJson('/api/v1/provider/listings')
            ->assertUnauthorized();
    }

    public function test_listings_support_pagination(): void
    {
        Listing::factory()->count(20)->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/listings?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5);
    }

    public function test_listings_can_be_filtered_by_status(): void
    {
        Listing::factory()->count(3)->active()->create(['user_id' => $this->provider->id]);
        Listing::factory()->count(2)->pending()->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson('/api/v1/provider/listings?status=active');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    // ==================== STORE ====================

    public function test_provider_can_create_a_listing(): void
    {
        $vertical = \App\Models\Vertical::factory()->create();
        $category = \App\Models\Category::factory()->create(['vertical_id' => $vertical->id]);

        $data = [
            'title' => 'My New Listing',
            'description' => 'A great listing with excellent facilities.',
            'vertical_id' => $vertical->id,
            'category_id' => $category->id,
            'price' => 100.00,
            'pricing_type' => 'fixed',
            'address' => '123 Main St',
            'city' => 'New York',
            'country' => 'US',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
        ];

        $response = $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/listings', $data);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'My New Listing')
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseHas('listings', [
            'title' => 'My New Listing',
            'user_id' => $this->provider->id,
        ]);
    }

    public function test_create_listing_requires_title(): void
    {
        $response = $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/listings', ['description' => 'Missing title']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    public function test_create_listing_requires_valid_vertical(): void
    {
        $response = $this->actingAs($this->provider)
            ->postJson('/api/v1/provider/listings', [
                'title' => 'Test',
                'vertical_id' => 99999,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['vertical_id']);
    }

    public function test_customer_cannot_create_listing(): void
    {
        $this->actingAs($this->customer)
            ->postJson('/api/v1/provider/listings', ['title' => 'Test'])
            ->assertForbidden();
    }

    // ==================== SHOW ====================

    public function test_provider_can_view_own_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/listings/{$listing->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $listing->id);
    }

    public function test_provider_cannot_view_other_providers_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->otherProvider->id]);

        $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/listings/{$listing->id}")
            ->assertForbidden();
    }

    // ==================== UPDATE ====================

    public function test_provider_can_update_own_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->putJson("/api/v1/provider/listings/{$listing->id}", [
                'title' => 'Updated Title',
                'description' => 'Updated description.',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated Title');

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'title' => 'Updated Title']);
    }

    public function test_provider_cannot_update_other_providers_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->otherProvider->id]);

        $this->actingAs($this->provider)
            ->putJson("/api/v1/provider/listings/{$listing->id}", ['title' => 'Hacked'])
            ->assertForbidden();
    }

    // ==================== DESTROY ====================

    public function test_provider_can_delete_own_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $this->actingAs($this->provider)
            ->deleteJson("/api/v1/provider/listings/{$listing->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('listings', ['id' => $listing->id]);
    }

    public function test_provider_cannot_delete_other_providers_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->otherProvider->id]);

        $this->actingAs($this->provider)
            ->deleteJson("/api/v1/provider/listings/{$listing->id}")
            ->assertForbidden();
    }

    // ==================== MEDIA UPLOAD ====================

    public function test_provider_can_upload_listing_media(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/listings/{$listing->id}/media", [
                'file' => UploadedFile::fake()->image('photo.jpg'),
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('media', ['mediable_id' => $listing->id]);
    }

    public function test_provider_cannot_upload_media_to_other_providers_listing(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create(['user_id' => $this->otherProvider->id]);

        $this->actingAs($this->provider)
            ->postJson("/api/v1/provider/listings/{$listing->id}/media", [
                'file' => UploadedFile::fake()->image('photo.jpg'),
            ])
            ->assertForbidden();
    }

    // ==================== STATISTICS ====================

    public function test_provider_can_view_listing_statistics(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->provider->id]);

        $response = $this->actingAs($this->provider)
            ->getJson("/api/v1/provider/listings/{$listing->id}/statistics");

        $response->assertOk()
            ->assertJsonStructure(['total_bookings', 'total_earnings', 'average_rating']);
    }
}
