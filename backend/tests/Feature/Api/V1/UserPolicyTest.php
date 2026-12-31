<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_only_own_account(): void
    {
        $alice = User::factory()->client()->create();
        $bob = User::factory()->client()->create();

        $this->assertTrue(Gate::forUser($alice)->allows('view', $alice));
        $this->assertTrue(Gate::forUser($alice)->allows('update', $alice));
        $this->assertTrue(Gate::forUser($alice)->allows('delete', $alice));

        $this->assertFalse(Gate::forUser($alice)->allows('view', $bob));
        $this->assertFalse(Gate::forUser($alice)->allows('update', $bob));
        $this->assertFalse(Gate::forUser($alice)->allows('delete', $bob));
    }

    public function test_admin_can_view_any_user_but_cannot_delete_another_user_via_user_policy(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->client()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('view', $client));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $client));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $client));
    }

    public function test_barber_cannot_access_another_users_account(): void
    {
        $barber = User::factory()->barber()->create();
        $other = User::factory()->client()->create();

        $this->assertFalse(Gate::forUser($barber)->allows('view', $other));
        $this->assertFalse(Gate::forUser($barber)->allows('update', $other));
        $this->assertFalse(Gate::forUser($barber)->allows('delete', $other));
    }
}
