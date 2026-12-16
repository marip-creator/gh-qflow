<?php

namespace Tests\Feature;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_staff_account_with_station_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $station = Station::create(['name' => 'Records', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Records Staff',
            'email' => 'records.staff@example.test',
            'password' => 'StrongPass123',
            'role' => 'records',
            'station_id' => $station->id,
        ]);

        $response->assertRedirect(route('admin.users', ['tab' => 'staff']))
            ->assertSessionHas('success');

        $user = User::where('email', 'records.staff@example.test')->firstOrFail();

        $this->assertSame('records', $user->role);
        $this->assertSame($station->id, $user->station_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
    }

    public function test_admin_cannot_create_station_staff_without_a_station_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.users'))->post(route('admin.users.store'), [
            'name' => 'Unassigned Records Staff',
            'email' => 'unassigned.records@example.test',
            'password' => 'StrongPass123',
            'role' => 'records',
        ])->assertSessionHasErrors('station_id');

        $this->assertDatabaseMissing('users', ['email' => 'unassigned.records@example.test']);
    }

    public function test_admin_cannot_assign_staff_to_the_wrong_station(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $accounting = Station::create(['name' => 'Accounting', 'is_active' => true]);

        $this->actingAs($admin)->from(route('admin.users'))->post(route('admin.users.store'), [
            'name' => 'Misassigned Records Staff',
            'email' => 'misassigned.records@example.test',
            'password' => 'StrongPass123',
            'role' => 'records',
            'station_id' => $accounting->id,
        ])->assertSessionHasErrors('station_id');

        $this->assertDatabaseMissing('users', ['email' => 'misassigned.records@example.test']);
    }

    public function test_admin_cannot_assign_staff_to_an_inactive_station(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $records = Station::create(['name' => 'Records', 'is_active' => false]);

        $this->actingAs($admin)->from(route('admin.users'))->post(route('admin.users.store'), [
            'name' => 'Inactive Station Staff',
            'email' => 'inactive.station@example.test',
            'password' => 'StrongPass123',
            'role' => 'records',
            'station_id' => $records->id,
        ])->assertSessionHasErrors('station_id');

        $this->assertDatabaseMissing('users', ['email' => 'inactive.station@example.test']);
    }

    public function test_admin_account_is_created_without_a_station_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $records = Station::create(['name' => 'Records', 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Additional Administrator',
            'email' => 'additional.admin@example.test',
            'password' => 'StrongPass123',
            'role' => 'admin',
            'station_id' => $records->id,
        ])->assertRedirect(route('admin.users', ['tab' => 'staff']))->assertSessionHas('success');

        $created = User::where('email', 'additional.admin@example.test')->firstOrFail();
        $this->assertNull($created->station_id);
    }

    public function test_admin_cannot_create_an_end_user_through_staff_account_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.users'))->post(route('admin.users.store'), [
            'name' => 'Student Account',
            'email' => 'student.new@example.test',
            'password' => 'StrongPass123',
            'role' => 'student',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'student.new@example.test']);
    }

    public function test_admin_cannot_create_a_duplicate_email_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['email' => 'existing@example.test']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Duplicate',
            'email' => 'existing@example.test',
            'password' => 'StrongPass123',
            'role' => 'records',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.toggle', $admin))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_deactivate_and_reactivate_another_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'records']);

        $this->actingAs($admin)->post(route('admin.users.toggle', $staff))
            ->assertRedirect();

        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.users.toggle', $staff))
            ->assertRedirect();

        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_non_admin_cannot_access_admin_user_management(): void
    {
        $staff = User::factory()->create(['role' => 'records']);

        $this->actingAs($staff)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('admin.users.store'), [
                'name' => 'Unauthorized',
                'email' => 'unauthorized@example.test',
                'password' => 'StrongPass123',
                'role' => 'records',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($admin)->post(route('admin.users.reset', $staff), [
            'password' => 'NewStrongPass123',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewStrongPass123', $staff->fresh()->password));
    }

    public function test_admin_can_create_update_and_toggle_a_faq(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.faqs.store'), [
            'category' => 'Documents',
            'keywords' => 'tor, transcript, records',
            'question' => 'How do I request a TOR?',
            'answer' => 'Submit a request through QFlow.',
        ])->assertRedirect(route('admin.faqs'))->assertSessionHas('success');

        $faq = ChatbotFaq::where('question', 'How do I request a TOR?')->firstOrFail();
        $this->assertTrue($faq->is_active);

        $this->actingAs($admin)->put(route('admin.faqs.update', $faq), [
            'category' => 'Records',
            'keywords' => 'tor, transcript',
            'question' => 'How can I request my TOR?',
            'answer' => 'Visit the Records station.',
        ])->assertRedirect(route('admin.faqs'));

        $this->assertSame('How can I request my TOR?', $faq->fresh()->question);
        $this->assertSame('Visit the Records station.', $faq->fresh()->answer);

        $this->actingAs($admin)->post(route('admin.faqs.toggle', $faq))
            ->assertRedirect(route('admin.faqs'));

        $this->assertFalse($faq->fresh()->is_active);
    }

    public function test_admin_can_convert_pending_chatbot_log_into_faq(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $log = ChatbotLog::create([
            'session_id' => 'admin-convert-session',
            'user_message' => 'How can I request my TOR?',
            'bot_response' => 'I could not find an answer.',
            'review_status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.faqs.convert', $log), [
            'category' => 'Records',
            'keywords' => 'tor, transcript',
            'question' => 'How can I request my TOR?',
            'answer' => 'Submit a request through QFlow.',
        ])->assertRedirect(route('admin.faqs'))->assertSessionHas('success');

        $log->refresh();

        $this->assertSame('converted', $log->review_status);
        $this->assertNotNull($log->matched_faq_id);
        $this->assertDatabaseHas('chatbot_faqs', [
            'id' => $log->matched_faq_id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_dismiss_pending_and_review_ambiguous_chatbot_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $pending = ChatbotLog::create([
            'session_id' => 'pending-dismiss-session',
            'user_message' => 'Unanswered question',
            'bot_response' => 'Fallback',
            'review_status' => 'pending',
        ]);

        $ambiguous = ChatbotLog::create([
            'session_id' => 'ambiguous-review-session',
            'user_message' => 'Unclear question',
            'bot_response' => 'Please clarify.',
            'review_status' => 'ambiguous',
            'candidate_faq_ids' => [],
        ]);

        $this->actingAs($admin)->post(route('admin.faqs.dismiss', $pending))
            ->assertRedirect(route('admin.faqs'));

        $this->actingAs($admin)->post(route('admin.faqs.ambiguous.review', $ambiguous))
            ->assertRedirect(route('admin.faqs'));

        $this->assertSame('dismissed', $pending->fresh()->review_status);
        $this->assertSame('reviewed', $ambiguous->fresh()->review_status);
    }

    public function test_admin_report_filters_audit_logs_by_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'student']);
        $station = Station::create(['name' => 'Records', 'is_active' => true]);

        $ticket = Ticket::create([
            'ticket_number' => 'QF-ADMIN-REPORT-001',
            'user_id' => $requester->id,
            'purpose' => 'TOR',
            'status' => 'completed',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => $station->id,
            'staff_id' => $admin->id,
            'action' => 'completed',
            'notes' => 'Completed test action',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => $station->id,
            'staff_id' => $admin->id,
            'action' => 'cancelled',
            'notes' => 'Cancelled test action',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['action' => 'completed']))
            ->assertOk()
            ->assertViewHas('totalLogs', 1)
            ->assertViewHas('completedActions', 1)
            ->assertViewHas('cancelledActions', 0);
    }
}
