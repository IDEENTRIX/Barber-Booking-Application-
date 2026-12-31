<?php

namespace Tests\Feature\Api\V1;

use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\SpecialtySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpecialtySeeder::class);
    }

    public function test_public_can_list_seeded_specialties(): void
    {
        $response = $this->getJson('/api/v1/specialties');

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonFragment(['slug' => 'fade'])
            ->assertJsonFragment(['slug' => 'waves'])
            ->assertJsonFragment(['slug' => 'beard'])
            ->assertJsonFragment(['slug' => 'shave']);
    }

    public function test_shop_owner_can_create_and_update_shop_with_specialties(): void
    {
        $owner = User::factory()->shopOwner()->create();
        $fade = Specialty::query()->where('slug', 'fade')->firstOrFail();
        $beard = Specialty::query()->where('slug', 'beard')->firstOrFail();

        Sanctum::actingAs($owner);

        $create = $this->postJson('/api/v1/barber/shop', [
            'name' => 'Crown Cuts Studio',
            'description' => 'Sharp fades and classic shaves.',
            'address_line1' => '123 Main St',
            'city' => 'Austin',
            'region' => 'TX',
            'postal_code' => '78701',
            'country_code' => 'us',
            'latitude' => 30.2672,
            'longitude' => -97.7431,
            'timezone' => 'America/Chicago',
            'currency_code' => 'usd',
            'is_published' => true,
            'specialty_ids' => [$fade->id, $beard->id],
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.slug', 'crown-cuts-studio')
            ->assertJsonPath('data.country_code', 'US')
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.timezone', 'America/Chicago')
            ->assertJsonCount(2, 'data.specialties');

        // Cannot create a second shop for the same owner
        $this->postJson('/api/v1/barber/shop', [
            'name' => 'Second Shop',
            'address_line1' => '456 Oak Ave',
            'city' => 'Austin',
            'postal_code' => '78702',
            'country_code' => 'US',
            'timezone' => 'America/Chicago',
            'currency_code' => 'USD',
        ])->assertConflict();

        $this->patchJson('/api/v1/barber/shop', [
            'name' => 'Crown Cuts Downtown',
            'specialty_ids' => [$fade->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Crown Cuts Downtown')
            ->assertJsonCount(1, 'data.specialties');
    }

    public function test_public_shop_page_shows_published_and_hides_unpublished(): void
    {
        $published = Shop::factory()->create(['slug' => 'fresh-fades', 'is_published' => true]);
        Service::factory()->for($published)->create(['name' => 'Skin Fade', 'is_active' => true]);
        Service::factory()->for($published)->create(['name' => 'Hidden Service', 'is_active' => false]);
        Chair::factory()->for($published)->create(['display_name' => 'Chair 1', 'is_active' => true]);
        Chair::factory()->for($published)->create(['display_name' => 'Broken Chair', 'is_active' => false]);

        $unpublished = Shop::factory()->unpublished()->create(['slug' => 'draft-shop']);

        $this->getJson("/api/v1/shops/{$published->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'fresh-fades')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.chairs');

        $this->getJson("/api/v1/shops/{$unpublished->slug}")->assertNotFound();
    }

    public function test_service_crud_and_deposit_minor_unit_validation(): void
    {
        $owner = User::factory()->shopOwner()->create();
        Shop::factory()->for($owner, 'owner')->create(['currency_code' => 'USD']);

        Sanctum::actingAs($owner);

        // Deposit greater than price must fail
        $this->postJson('/api/v1/barber/services', [
            'name' => 'Invalid Fade',
            'duration_minutes' => 30,
            'price_minor' => 2000,
            'deposit_minor' => 2500,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['deposit_minor']);

        // Wrong currency must fail
        $this->postJson('/api/v1/barber/services', [
            'name' => 'Wrong Currency',
            'duration_minutes' => 30,
            'price_minor' => 2000,
            'deposit_minor' => 500,
            'currency_code' => 'GBP',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['currency_code']);

        $created = $this->postJson('/api/v1/barber/services', [
            'name' => 'Razor Fade',
            'duration_minutes' => 45,
            'price_minor' => 4500,
            'deposit_minor' => 1500,
        ])->assertCreated()
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.price_minor', 4500)
            ->assertJsonPath('data.deposit_minor', 1500);

        $serviceId = (int) $created->json('data.id');

        // Partial update lowering price below existing deposit must fail
        $this->patchJson("/api/v1/barber/services/{$serviceId}", [
            'price_minor' => 1000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['deposit_minor']);

        $this->patchJson("/api/v1/barber/services/{$serviceId}", [
            'price_minor' => 5000,
        ])->assertOk()
            ->assertJsonPath('data.price_minor', 5000);

        $this->deleteJson("/api/v1/barber/services/{$serviceId}")->assertNoContent();
        $this->assertSoftDeleted('services', ['id' => $serviceId]);
    }

    public function test_hours_and_schedule_exceptions_validation(): void
    {
        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->for($owner, 'owner')->create();
        $chair = Chair::factory()->for($shop)->create();

        Sanctum::actingAs($owner);

        // Close before open must fail
        $this->putJson('/api/v1/barber/hours', [
            'hours' => [
                ['day_of_week' => 1, 'is_closed' => false, 'open_time' => '18:00', 'close_time' => '09:00'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['hours.0.close_time']);

        $this->putJson('/api/v1/barber/hours', [
            'hours' => [
                ['day_of_week' => 0, 'is_closed' => true],
                ['day_of_week' => 1, 'is_closed' => false, 'open_time' => '09:00', 'close_time' => '18:00'],
            ],
        ])->assertOk()
            ->assertJsonCount(2, 'data');

        $exc = $this->postJson('/api/v1/barber/exceptions', [
            'chair_id' => $chair->id,
            'starts_at' => '2027-01-15T14:00:00Z',
            'ends_at' => '2027-01-15T18:00:00Z',
            'is_closed' => true,
            'reason' => 'Afternoon off',
        ])->assertCreated()
            ->assertJsonPath('data.chair_id', $chair->id);

        $exceptionId = (int) $exc->json('data.id');

        $this->deleteJson("/api/v1/barber/exceptions/{$exceptionId}")->assertNoContent();
        $this->assertDatabaseMissing('schedule_exceptions', ['id' => $exceptionId]);
    }

    public function test_photo_upload_cover_switch_and_delete(): void
    {
        Storage::fake('public');
        config(['barberflow.photos_disk' => 'public']);

        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->for($owner, 'owner')->create();

        Sanctum::actingAs($owner);

        $first = $this->postJson('/api/v1/barber/photos', [
            'photo' => UploadedFile::fake()->image('front.jpg', 800, 600),
            'alt_text' => 'Shop front',
            'is_cover' => true,
        ])->assertCreated()
            ->assertJsonPath('data.is_cover', true);

        $second = $this->postJson('/api/v1/barber/photos', [
            'photo' => UploadedFile::fake()->image('chair.png', 800, 600),
            'alt_text' => 'Main chair',
            'is_cover' => true,
        ])->assertCreated()
            ->assertJsonPath('data.is_cover', true);

        $firstId = (int) $first->json('data.id');
        $secondId = (int) $second->json('data.id');

        // Only the second photo should now be cover
        $this->assertDatabaseHas('shop_photos', ['id' => $firstId, 'is_cover' => false]);
        $this->assertDatabaseHas('shop_photos', ['id' => $secondId, 'is_cover' => true]);

        $pathToDelete = (string) $shop->photos()->whereKey($secondId)->value('path');
        Storage::disk('public')->assertExists($pathToDelete);

        $this->deleteJson("/api/v1/barber/photos/{$secondId}")->assertNoContent();
        Storage::disk('public')->assertMissing($pathToDelete);
        $this->assertDatabaseMissing('shop_photos', ['id' => $secondId]);
    }
}
