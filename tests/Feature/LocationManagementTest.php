<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_locations(): void
    {
        $this->get(route('locations.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_location_list(): void
    {
        $user = User::factory()->create();
        Location::factory()->count(3)->create();

        $this->actingAs($user)
            ->get(route('locations.index'))
            ->assertOk()
            ->assertSee(__('Locations'));
    }

    public function test_user_can_create_a_location(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('locations.store'), [
            'name' => 'TCB Riverport Sales',
            'code' => 'LOC-RIVER',
            'address' => '14 Jetty Road',
            'city' => 'Barishal',
            'contact_person' => 'Amina Rahman',
            'contact_number' => '01712000099',
            'is_active' => '1',
            'description' => 'Independent riverport sales unit',
        ]);

        $location = Location::query()->where('code', 'LOC-RIVER')->first();

        $this->assertNotNull($location);
        $response->assertRedirect(route('locations.show', $location));
        $this->assertDatabaseHas('locations', [
            'name' => 'TCB Riverport Sales',
            'code' => 'LOC-RIVER',
            'contact_person' => 'Amina Rahman',
            'is_active' => 1,
        ]);
    }

    public function test_location_quick_create_returns_json(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('locations.store'), [
            'name' => 'Quick Depot',
            'code' => 'LOC-QUICK',
            'is_active' => '1',
            '_wants_json' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('location.name', 'Quick Depot')
            ->assertJsonPath('location.code', 'LOC-QUICK');

        $this->assertDatabaseHas('locations', [
            'name' => 'Quick Depot',
            'code' => 'LOC-QUICK',
        ]);
    }

    public function test_location_code_must_be_unique(): void
    {
        $user = User::factory()->create();
        Location::factory()->create(['code' => 'LOC-DUP']);

        $this->actingAs($user)
            ->post(route('locations.store'), [
                'name' => 'Duplicate Unit',
                'code' => 'LOC-DUP',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_user_can_view_location_details(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create([
            'name' => 'TCB Detail Check',
            'code' => 'LOC-DETAIL',
        ]);

        $this->actingAs($user)
            ->get(route('locations.show', $location))
            ->assertOk()
            ->assertSee('TCB Detail Check')
            ->assertSee('LOC-DETAIL');
    }

    public function test_user_can_update_a_location(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create([
            'name' => 'Old Name',
            'code' => 'LOC-OLD',
        ]);

        $response = $this->actingAs($user)->put(route('locations.update', $location), [
            'name' => 'Updated Location',
            'code' => 'LOC-NEW',
            'address' => 'Updated Street',
            'city' => 'Dhaka',
            'contact_person' => 'Updated Person',
            'contact_number' => '01811000011',
            'is_active' => '1',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('locations.show', $location));

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Updated Location',
            'code' => 'LOC-NEW',
            'contact_person' => 'Updated Person',
        ]);
    }

    public function test_user_can_toggle_location_status(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->patch(route('locations.toggle-status', $location))
            ->assertRedirect();

        $this->assertFalse($location->fresh()->is_active);

        $this->actingAs($user)
            ->patch(route('locations.toggle-status', $location))
            ->assertRedirect();

        $this->assertTrue($location->fresh()->is_active);
    }

    public function test_locations_can_be_searched_and_filtered(): void
    {
        $user = User::factory()->create();

        Location::factory()->create([
            'name' => 'Active North Unit',
            'code' => 'LOC-ANU',
            'is_active' => true,
        ]);

        Location::factory()->inactive()->create([
            'name' => 'Inactive South Unit',
            'code' => 'LOC-ISU',
        ]);

        $this->actingAs($user)
            ->get(route('locations.index', ['search' => 'North', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Active North Unit')
            ->assertDontSee('Inactive South Unit');
    }

    public function test_additional_locations_can_be_added_dynamically(): void
    {
        $user = User::factory()->create();
        Location::factory()->count(5)->create();

        $this->actingAs($user)->post(route('locations.store'), [
            'name' => 'Sixth Independent Unit',
            'code' => 'LOC-SIX',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(6, Location::query()->count());
    }

    public function test_location_can_be_created_via_quick_json_request(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('locations.store'), [
                'name' => 'Quick Depot',
                'code' => 'LOC-QUICK',
                'is_active' => '1',
            ]);

        $response->assertCreated()
            ->assertJsonPath('location.name', 'Quick Depot')
            ->assertJsonPath('location.code', 'LOC-QUICK');

        $this->assertDatabaseHas('locations', [
            'name' => 'Quick Depot',
            'code' => 'LOC-QUICK',
            'is_active' => 1,
        ]);
    }
}
