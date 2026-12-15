<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_deactivate_and_reactivate_a_station(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $records = Station::create([
            'name' => 'Records',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.stations.toggle', $records))
            ->assertRedirect();

        $this->assertFalse((bool) $records->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.stations.toggle', $records))
            ->assertRedirect();

        $this->assertTrue((bool) $records->fresh()->is_active);
    }

    public function test_non_admin_staff_cannot_toggle_a_station(): void
    {
        $records = Station::create([
            'name' => 'Records',
            'is_active' => true,
        ]);

        $staff = User::factory()->create([
            'role' => 'records',
            'station_id' => $records->id,
        ]);

        $this->actingAs($staff)
            ->post(route('admin.stations.toggle', $records))
            ->assertForbidden();

        $this->assertTrue((bool) $records->fresh()->is_active);
    }

    public function test_staff_cannot_call_tickets_when_their_station_is_inactive(): void
    {
        $records = Station::create([
            'name' => 'Records',
            'is_active' => false,
        ]);

        $staff = User::factory()->create([
            'role' => 'records',
            'station_id' => $records->id,
        ]);

        $this->actingAs($staff)
            ->from(route('records.dashboard'))
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertForbidden();
    }

    public function test_staff_cannot_operate_a_station_they_are_not_assigned_to(): void
    {
        // The application currently maps Records, Accounting, and Cashier to
        // station IDs 1, 2, and 3 respectively. Create them in that order.
        $stations = $this->createStandardStations();

        $recordsStaffAssignedToAccounting = User::factory()->create([
            'role' => 'records',
            'station_id' => $stations['accounting']->id,
        ]);

        $this->actingAs($recordsStaffAssignedToAccounting)
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertForbidden();
    }

    public function test_staff_role_must_match_the_station_being_operated(): void
    {
        $stations = $this->createStandardStations();

        $accountingStaffAssignedToRecords = User::factory()->create([
            'role' => 'accounting',
            'station_id' => $stations['records']->id,
        ]);

        $this->actingAs($accountingStaffAssignedToRecords)
            ->post(route('accounting.call'), ['window_id' => 1])
            ->assertForbidden();
    }

    public function test_records_intake_and_release_accept_only_windows_one_through_ten(): void
    {
        $stations = $this->createStandardStations();

        $staff = User::factory()->create([
            'role' => 'records',
            'station_id' => $stations['records']->id,
        ]);

        $this->actingAs($staff)
            ->from(route('records.dashboard'))
            ->post(route('records.call.intake'), ['window_id' => 11])
            ->assertSessionHasErrors('window_id');

        $this->actingAs($staff)
            ->from(route('records.dashboard'))
            ->post(route('records.call.release'), ['window_id' => 11])
            ->assertSessionHasErrors('window_id');
    }

    public function test_accounting_and_cashier_accept_only_windows_one_through_five(): void
    {
        $stations = $this->createStandardStations();

        $accountingStaff = User::factory()->create([
            'role' => 'accounting',
            'station_id' => $stations['accounting']->id,
        ]);

        $cashierStaff = User::factory()->create([
            'role' => 'cashier',
            'station_id' => $stations['cashier']->id,
        ]);

        $this->actingAs($accountingStaff)
            ->from(route('accounting.dashboard'))
            ->post(route('accounting.call'), ['window_id' => 6])
            ->assertSessionHasErrors('window_id');

        $this->actingAs($cashierStaff)
            ->from(route('cashier.dashboard'))
            ->post(route('cashier.call'), ['window_id' => 6])
            ->assertSessionHasErrors('window_id');
    }

    public function test_admin_can_operate_an_active_station_without_a_station_assignment(): void
    {
        $stations = $this->createStandardStations();
        $admin = User::factory()->create([
            'role' => 'admin',
            'station_id' => null,
        ]);

        // With no waiting ticket, reaching the normal queue-empty response
        // proves the admin passed station authorization.
        $this->actingAs($admin)
            ->from(route('records.dashboard'))
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertRedirect(route('records.dashboard'))
            ->assertSessionHas('error', 'No tickets waiting in the intake queue.');
    }

    public function test_admin_cannot_operate_an_inactive_station(): void
    {
        $records = Station::create([
            'name' => 'Records',
            'is_active' => false,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'station_id' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertForbidden();
    }

    /**
     * Create stations in the ID order currently expected by TicketService:
     * Records = 1, Accounting = 2, Cashier = 3.
     *
     * This intentionally makes the existing hardcoded mapping explicit in
     * the tests; a future station-ID mapping refactor should update this setup.
     *
     * @return array<string, Station>
     */
    private function createStandardStations(): array
    {
        return [
            'records' => Station::create([
                'name' => 'Records',
                'is_active' => true,
            ]),
            'accounting' => Station::create([
                'name' => 'Accounting',
                'is_active' => true,
            ]),
            'cashier' => Station::create([
                'name' => 'Cashier',
                'is_active' => true,
            ]),
        ];
    }
}
