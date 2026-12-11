<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'password',
            'is_active' => false,
            'role' => 'student',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_the_next_web_request(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        // Simulate an administrator deactivating the account in another session.
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_requester_cannot_access_staff_or_admin_dashboards(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $this->actingAs($requester)
            ->get(route('records.dashboard'))
            ->assertForbidden();

        $this->actingAs($requester)
            ->get(route('accounting.dashboard'))
            ->assertForbidden();

        $this->actingAs($requester)
            ->get(route('cashier.dashboard'))
            ->assertForbidden();

        $this->actingAs($requester)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    
    public function test_staff_cannot_access_another_stations_dashboard(): void
    {
        // Create the station first to satisfy the station_id foreign key.
        $recordsStation = Station::create([
            'name' => 'Records',
            'is_active' => true,
        ]);

        $recordsStaff = User::factory()->create([
            'role' => 'records',
            'station_id' => $recordsStation->id,
        ]);

        $this->actingAs($recordsStaff)
            ->get(route('accounting.dashboard'))
            ->assertForbidden();

        $this->actingAs($recordsStaff)
            ->get(route('cashier.dashboard'))
            ->assertForbidden();

        $this->actingAs($recordsStaff)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_access_all_operational_dashboards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('records.dashboard'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('accounting.dashboard'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('cashier.dashboard'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}