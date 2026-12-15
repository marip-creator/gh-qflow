<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketStatusAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_requester_cannot_view_someone_elses_ticket_status_page(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $otherRequester = User::factory()->create(['role' => 'student']);
        $ticket = $this->createCompletedTicket($owner);

        $this->actingAs($otherRequester)
            ->get(route('tickets.show', $ticket->ticket_number))
            ->assertForbidden();
    }

    public function test_operational_staff_can_view_a_requesters_ticket_status_page(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $recordsStation = Station::create([
            'name' => 'Records',
            'is_active' => true,
        ]);
        $recordsStaff = User::factory()->create([
            'role' => 'records',
            'station_id' => $recordsStation->id,
        ]);
        $ticket = $this->createCompletedTicket($owner);

        $this->actingAs($recordsStaff)
            ->get(route('tickets.show', $ticket->ticket_number))
            ->assertOk()
            ->assertSee($ticket->display_number);
    }

    private function createCompletedTicket(User $owner): Ticket
    {
        return Ticket::create([
            'ticket_number' => 'QF-STATUS-AUTH-' . strtoupper(bin2hex(random_bytes(3))),
            'user_id' => $owner->id,
            'purpose' => 'TOR',
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
    }
}
