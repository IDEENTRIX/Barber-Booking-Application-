<?php

namespace Tests\Feature\Api\V1;

use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_shop_cannot_read_or_modify_another_shops_data(): void
    {
        Storage::fake('public');

        $ownerA = User::factory()->shopOwner()->create();
        $shopA = Shop::factory()->for($ownerA, 'owner')->create(['name' => 'Shop A']);

        $ownerB = User::factory()->shopOwner()->create();
        $shopB = Shop::factory()->for($ownerB, 'owner')->create(['name' => 'Shop B']);
        $serviceB = Service::factory()->for($shopB)->create();
        $chairB = Chair::factory()->for($shopB)->create();
        $exceptionB = ScheduleException::factory()->for($shopB)->create(['chair_id' => $chairB->id]);
        $photoB = ShopPhoto::factory()->for($shopB)->create(['disk' => 'public', 'path' => 'shops/b/test.jpg']);
        Storage::disk('public')->put($photoB->path, 'fake-image');

        Sanctum::actingAs($ownerA);

        // Listing returns only Shop A's data (empty here)
        $this->getJson('/api/v1/barber/shop')
            ->assertOk()
            ->assertJsonPath('data.id', $shopA->id);

        $this->getJson('/api/v1/barber/services')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/barber/chairs')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/barber/exceptions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/barber/photos')->assertOk()->assertJsonCount(0, 'data');

        // Mutating Shop B's resources must return 403
        $this->patchJson("/api/v1/barber/services/{$serviceB->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->deleteJson("/api/v1/barber/services/{$serviceB->id}")->assertForbidden();

        $this->patchJson("/api/v1/barber/chairs/{$chairB->id}", ['display_name' => 'Hacked'])->assertForbidden();
        $this->deleteJson("/api/v1/barber/chairs/{$chairB->id}")->assertForbidden();

        $this->deleteJson("/api/v1/barber/exceptions/{$exceptionB->id}")->assertForbidden();

        $this->patchJson("/api/v1/barber/photos/{$photoB->id}", ['is_cover' => true])->assertForbidden();
        $this->deleteJson("/api/v1/barber/photos/{$photoB->id}")->assertForbidden();

        // Creating an exception targeting Shop B's chair must fail validation
        $this->postJson('/api/v1/barber/exceptions', [
            'chair_id' => $chairB->id,
            'starts_at' => '2027-02-01T10:00:00Z',
            'ends_at' => '2027-02-01T12:00:00Z',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['chair_id']);

        Storage::disk('public')->assertExists($photoB->path);
    }

    public function test_client_cannot_create_shop(): void
    {
        $client = User::factory()->client()->create();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/barber/shop', [
            'name' => 'Unauthorized Shop',
            'address_line1' => '1 St',
            'city' => 'NYC',
            'postal_code' => '10001',
            'country_code' => 'US',
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
        ])->assertForbidden();
    }
}
