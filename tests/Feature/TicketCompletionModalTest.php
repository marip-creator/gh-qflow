<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCompletionModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_owner_can_poll_their_ticket_status(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $ticket = Ticket::create([
            'ticket_number' => 'QF-COMPLETE-001',
            'user_id' => $user->id,
            'purpose' => 'TOR',
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($user)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('terminal', true);
    }

    public function test_another_requester_cannot_poll_someone_elses_ticket(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $otherUser = User::factory()->create(['role' => 'student']);
        $ticket = Ticket::create([
            'ticket_number' => 'QF-COMPLETE-002',
            'user_id' => $owner->id,
            'purpose' => 'TOR',
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($otherUser)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertForbidden();
    }

    public function test_live_status_page_displays_completion_modal_for_completed_ticket(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $ticket = Ticket::create([
            'ticket_number' => 'QF-COMPLETE-003',
            'user_id' => $user->id,
            'purpose' => 'TOR',
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('tickets.show', $ticket->ticket_number))
            ->assertOk()
            ->assertSee('ticket-completion-modal')
            ->assertSee('Your request has been completed!')
            ->assertSee('Return to Dashboard')
            ->assertSee(route('tickets.state', $ticket->ticket_number));
    }

    public function test_live_status_state_endpoint_reports_active_tickets_as_non_terminal(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $ticket = Ticket::create([
            'ticket_number' => 'QF-COMPLETE-004',
            'user_id' => $user->id,
            'purpose' => 'TOR',
            'status' => 'waiting_records_intake',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($user)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertOk()
            ->assertJsonPath('status', 'waiting_records_intake')
            ->assertJsonPath('terminal', false);
    }
}