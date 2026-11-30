<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\TicketPurpose;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketPurposeTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_can_only_see_the_six_supported_ticket_purposes(): void
    {
        $response = $this->actingAs(User::factory()->create([
            'role' => 'student',
        ]))->get(route('tickets.create'));

        $response->assertOk();

        foreach (TicketPurpose::ALL as $purpose) {
            $response->assertSeeText($purpose);
        }

        $response->assertDontSeeText('Prospectus');
        $response->assertDontSeeText('Payment Only');
        $response->assertDontSeeText('Inquiry Only');
    }

    public function test_removed_purposes_are_rejected_by_server_side_validation(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        foreach (['Prospectus', 'Payment Only', 'Inquiry Only'] as $purpose) {
            $response = $this->actingAs($user)->from(route('tickets.create'))->post(
                route('tickets.store'),
                ['purpose' => $purpose]
            );

            $response->assertRedirect(route('tickets.create'));
            $response->assertSessionHasErrors('purpose');
        }
    }

    public function test_notes_are_required_when_purpose_is_others(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($user)->from(route('tickets.create'))->post(
            route('tickets.store'),
            ['purpose' => 'Others', 'notes' => '']
        );

        $response->assertRedirect(route('tickets.create'));
        $response->assertSessionHasErrors('notes');
    }

    public function test_notes_remain_optional_for_other_supported_purposes(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $ticket = new Ticket([
            'ticket_number' => 'A-TEST-001',
            'display_number' => 'A-001',
            'purpose' => 'TOR',
            'status' => 'waiting_records_intake',
        ]);

        $this->mock(TicketService::class, function ($mock) use ($user, $ticket) {
            $mock->shouldReceive('createTicket')
                ->once()
                ->with($user, 'TOR', null)
                ->andReturn($ticket);
        });

        $response = $this->actingAs($user)->post(route('tickets.store'), [
            'purpose' => 'TOR',
        ]);

        $response->assertOk();
        $response->assertViewIs('tickets.created');
        $response->assertViewHas('ticket', $ticket);
    }

    public function test_others_can_be_submitted_when_notes_are_provided(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $ticket = new Ticket([
            'ticket_number' => 'A-TEST-002',
            'display_number' => 'A-002',
            'purpose' => 'Others',
            'status' => 'waiting_records_intake',
        ]);

        $this->mock(TicketService::class, function ($mock) use ($user, $ticket) {
            $mock->shouldReceive('createTicket')
                ->once()
                ->with($user, 'Others', 'Certificate of enrollment for scholarship')
                ->andReturn($ticket);
        });

        $response = $this->actingAs($user)->post(route('tickets.store'), [
            'purpose' => 'Others',
            'notes' => 'Certificate of enrollment for scholarship',
        ]);

        $response->assertOk();
        $response->assertViewIs('tickets.created');
        $response->assertViewHas('ticket', $ticket);
    }
}