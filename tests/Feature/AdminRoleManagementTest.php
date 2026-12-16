<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function makeStation(string $name, bool $active = true): Station
    {
        return Station::create(['name' => $name, 'is_active' => $active]);
    }

    public function test_admin_user_page_displays_role_edit_controls_for_other_accounts(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['tab' => 'users']))
            ->assertOk()
            ->assertSee('Edit Role')
            ->assertSee('edit-role-modal')
            ->assertSee('Save Role');
    }

    public function test_admin_can_change_an_end_user_to_another_end_user_role_and_station_is_cleared(): void
    {
        $admin = $this->makeAdmin();
        $records = $this->makeStation('Records');
        $user = User::factory()->create([
            'role' => 'student',
            'station_id' => $records->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.role', $user), ['role' => 'parent'])
            ->assertRedirect(route('admin.users', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('parent', $user->fresh()->role);
        $this->assertNull($user->fresh()->station_id);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_can_promote_an_end_user_to_staff_with_the_matching_station(): void
    {
        $admin = $this->makeAdmin();
        $records = $this->makeStation('Records');
        $user = User::factory()->create(['role' => 'student', 'station_id' => null]);

        $this->actingAs($admin)
            ->put(route('admin.users.role', $user), [
                'role' => 'records',
                'station_id' => $records->id,
            ])
            ->assertRedirect(route('admin.users', ['tab' => 'staff']))
            ->assertSessionHas('success');

        $this->assertSame('records', $user->fresh()->role);
        $this->assertSame($records->id, $user->fresh()->station_id);
    }

    public function test_admin_cannot_change_staff_role_to_a_mismatched_station(): void
    {
        $admin = $this->makeAdmin();
        $accounting = $this->makeStation('Accounting');
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'users']))
            ->put(route('admin.users.role', $user), [
                'role' => 'records',
                'station_id' => $accounting->id,
                'role_edit_user_id' => $user->id,
            ])
            ->assertSessionHasErrors('station_id');

        $this->assertSame('student', $user->fresh()->role);
        $this->assertNull($user->fresh()->station_id);
    }

    public function test_admin_cannot_change_staff_role_without_a_required_station(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'users']))
            ->put(route('admin.users.role', $user), [
                'role' => 'cashier',
                'role_edit_user_id' => $user->id,
            ])
            ->assertSessionHasErrors('station_id');

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_admin_cannot_assign_staff_role_to_an_inactive_station(): void
    {
        $admin = $this->makeAdmin();
        $cashier = $this->makeStation('Cashier', false);
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'users']))
            ->put(route('admin.users.role', $user), [
                'role' => 'cashier',
                'station_id' => $cashier->id,
                'role_edit_user_id' => $user->id,
            ])
            ->assertSessionHasErrors('station_id');

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_changing_staff_to_beneficiary_clears_station_and_preserves_inactive_status(): void
    {
        $admin = $this->makeAdmin();
        $records = $this->makeStation('Records');
        $user = User::factory()->create([
            'role' => 'records',
            'station_id' => $records->id,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.role', $user), ['role' => 'teacher'])
            ->assertRedirect(route('admin.users', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('teacher', $user->fresh()->role);
        $this->assertNull($user->fresh()->station_id);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_cannot_assign_an_unsupported_role_value(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'users']))
            ->put(route('admin.users.role', $user), [
                'role' => 'super_admin',
                'role_edit_user_id' => $user->id,
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->put(route('admin.users.role', $admin), ['role' => 'student'])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_cannot_change_role_while_account_has_an_active_ticket(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['role' => 'student']);
        Ticket::create([
            'ticket_number' => 'ROLE-CHANGE-ACTIVE-001',
            'user_id' => $user->id,
            'purpose' => 'Transcript request',
            'status' => 'waiting_records_intake',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'users']))
            ->put(route('admin.users.role', $user), ['role' => 'parent'])
            ->assertRedirect(route('admin.users', ['tab' => 'users']))
            ->assertSessionHas('error');

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_admin_cannot_change_staff_role_while_the_staff_member_has_worked_on_an_active_ticket(): void
    {
        $admin = $this->makeAdmin();
        $staff = User::factory()->create(['role' => 'records']);
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = Ticket::create([
            'ticket_number' => 'ROLE-CHANGE-STAFF-ACTIVE-001',
            'user_id' => $requester->id,
            'purpose' => 'Transcript request',
            'status' => 'waiting_accounting',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => null,
            'staff_id' => $staff->id,
            'action' => 'at_records_intake',
            'notes' => null,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users', ['tab' => 'staff']))
            ->put(route('admin.users.role', $staff), [
                'role' => 'student',
                'role_edit_user_id' => $staff->id,
            ])
            ->assertRedirect(route('admin.users', ['tab' => 'staff']))
            ->assertSessionHas('error');

        $this->assertSame('records', $staff->fresh()->role);
    }

    public function test_admin_can_change_role_when_existing_tickets_are_terminal(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['role' => 'student']);
        Ticket::create([
            'ticket_number' => 'ROLE-CHANGE-DONE-001',
            'user_id' => $user->id,
            'purpose' => 'Transcript request',
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.role', $user), ['role' => 'alumni'])
            ->assertRedirect(route('admin.users', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('alumni', $user->fresh()->role);
    }

    public function test_admin_can_change_another_administrators_role_without_changing_own_access(): void
    {
        $admin = $this->makeAdmin();
        $otherAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.users.role', $otherAdmin), ['role' => 'student'])
            ->assertRedirect(route('admin.users', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('student', $otherAdmin->fresh()->role);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_non_admin_cannot_change_an_account_role(): void
    {
        $staff = User::factory()->create(['role' => 'records']);
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($staff)
            ->put(route('admin.users.role', $user), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame('student', $user->fresh()->role);
    }
}
