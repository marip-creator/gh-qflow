<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TicketLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Station $recordsStation;
    private Station $accountingStation;
    private Station $cashierStation;

    private User $recordsStaff;
    private User $accountingStaff;
    private User $cashierStaff;
    private int $ticketSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // TicketService currently maps station IDs 1, 2, and 3 to the
        // Records, Accounting, and Cashier roles respectively.
        $this->recordsStation = Station::create([
            'name' => 'Records',
            'is_active' => true,
        ]);

        $this->accountingStation = Station::create([
            'name' => 'Accounting',
            'is_active' => true,
        ]);

        $this->cashierStation = Station::create([
            'name' => 'Cashier',
            'is_active' => true,
        ]);

        $this->recordsStaff = User::factory()->create([
            'role' => 'records',
            'station_id' => $this->recordsStation->id,
        ]);

        $this->accountingStaff = User::factory()->create([
            'role' => 'accounting',
            'station_id' => $this->accountingStation->id,
        ]);

        $this->cashierStaff = User::factory()->create([
            'role' => 'cashier',
            'station_id' => $this->cashierStation->id,
        ]);
    }

    public function test_requester_can_create_a_ticket_and_creation_is_logged(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($requester)->post(route('tickets.store'), [
            'purpose' => 'TOR',
        ]);

        $response->assertOk();

        $ticket = Ticket::where('user_id', $requester->id)->firstOrFail();

        $this->assertSame('waiting_records_intake', $ticket->status);
        $this->assertNotEmpty($ticket->ticket_number);
        $this->assertSame('unpaid', $ticket->payment_status);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'created',
            'staff_id' => null,
        ]);
    }

    public function test_ticket_can_complete_the_full_records_accounting_cashier_release_workflow(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester);

        // Records Intake calls the ticket and records the fee before forwarding.
        $this->actingAs($this->recordsStaff)
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_records_intake', $ticket->status);
        $this->assertSame(1, $ticket->window_id);
        $this->assertNotNull($ticket->called_at);

        $this->actingAs($this->recordsStaff)
            ->post(route('records.forward.accounting', $ticket), ['amount_due' => 150])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('waiting_accounting', $ticket->status);
        $this->assertNull($ticket->window_id);
        $this->assertNull($ticket->called_at);
        $this->assertEquals('150.00', $ticket->amount_due);

        // Accounting processes the request and forwards it to Cashier.
        $this->actingAs($this->accountingStaff)
            ->post(route('accounting.call'), ['window_id' => 2])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_accounting', $ticket->status);
        $this->assertSame(2, $ticket->window_id);

        $this->actingAs($this->accountingStaff)
            ->post(route('accounting.forward.cashier', $ticket))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('waiting_cashier', $ticket->status);
        $this->assertNull($ticket->window_id);

        // Cashier records payment and moves the ticket to Release.
        $this->actingAs($this->cashierStaff)
            ->post(route('cashier.call'), ['window_id' => 1])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_cashier', $ticket->status);
        $this->assertSame(1, $ticket->window_id);

        $this->actingAs($this->cashierStaff)
            ->post(route('cashier.pay', $ticket), [
                'payment_method' => 'cash',
                'reference_number' => 'CASH-TEST-001',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('waiting_release', $ticket->status);
        $this->assertSame('paid', $ticket->payment_status);
        $this->assertSame('cash', $ticket->payment_method);
        $this->assertSame('CASH-TEST-001', $ticket->payment_reference);
        $this->assertNull($ticket->window_id);

        // Records Release completes the ticket.
        $this->actingAs($this->recordsStaff)
            ->post(route('records.call.release'), ['window_id' => 3])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_release', $ticket->status);
        $this->assertSame(3, $ticket->window_id);

        $this->actingAs($this->recordsStaff)
            ->post(route('records.complete', $ticket))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('completed', $ticket->status);
        $this->assertNull($ticket->window_id);
        $this->assertNull($ticket->called_at);

        foreach ([
            'created',
            'at_records_intake',
            'waiting_accounting',
            'at_accounting',
            'waiting_cashier',
            'at_cashier',
            'waiting_release',
            'at_release',
            'completed',
        ] as $action) {
            $this->assertDatabaseHas('ticket_logs', [
                'ticket_id' => $ticket->id,
                'action' => $action,
            ]);
        }
    }

    public function test_calling_a_ticket_on_an_occupied_records_window_is_rejected(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $this->makeTicket($requester, [
            'status' => 'at_records_intake',
            'window_id' => 1,
            'called_at' => now(),
        ]);

        $waitingTicket = $this->makeTicket($requester, [
            'ticket_number' => 'A-OCCUPIED-002',
            'status' => 'waiting_records_intake',
        ]);

        $this->actingAs($this->recordsStaff)
            ->from(route('records.dashboard'))
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertRedirect(route('records.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame('waiting_records_intake', $waitingTicket->fresh()->status);
        $this->assertSame(1, $waitingTicket->logs()->count());
    }

    public function test_records_intake_and_release_share_the_same_physical_window_pool(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $this->makeTicket($requester, [
            'status' => 'at_records_intake',
            'window_id' => 4,
            'called_at' => now(),
        ]);

        $releaseTicket = $this->makeTicket($requester, [
            'ticket_number' => 'A-RELEASE-004',
            'status' => 'waiting_release',
        ]);

        $this->actingAs($this->recordsStaff)
            ->from(route('records.dashboard'))
            ->post(route('records.call.release'), ['window_id' => 4])
            ->assertRedirect(route('records.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame('waiting_release', $releaseTicket->fresh()->status);
        $this->assertNull($releaseTicket->fresh()->window_id);
    }

    public function test_ticket_can_be_held_and_recalled_to_an_available_window(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester, [
            'status' => 'at_records_intake',
            'window_id' => 3,
            'called_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($this->recordsStaff)
            ->post(route('records.hold', $ticket))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('held_records_intake', $ticket->status);
        $this->assertNull($ticket->window_id);
        $this->assertNull($ticket->called_at);

        $this->actingAs($this->recordsStaff)
            ->post(route('records.recall', $ticket), ['window_id' => 5])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_records_intake', $ticket->status);
        $this->assertSame(5, $ticket->window_id);
        $this->assertNotNull($ticket->called_at);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'held_records_intake',
        ]);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'at_records_intake',
            'notes' => 'Recalled from hold to Window 5',
        ]);
    }

    public function test_invalid_ticket_transition_does_not_change_ticket_or_create_a_log(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester);
        $initialLogCount = $ticket->logs()->count();

        $this->actingAs($this->recordsStaff);

        try {
            app(TicketService::class)->forwardTicket(
                $ticket,
                'completed',
                $this->recordsStation->id,
                'Invalid direct completion'
            );

            $this->fail('Expected an invalid transition to throw an exception.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Invalid transition', $exception->getMessage());
        }

        $this->assertSame('waiting_records_intake', $ticket->fresh()->status);
        $this->assertSame($initialLogCount, $ticket->fresh()->logs()->count());
    }

    public function test_requester_can_cancel_their_own_unpaid_ticket(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester);

        $this->actingAs($requester)
            ->post(route('tickets.cancel', $ticket))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('cancelled', $ticket->status);
        $this->assertNull($ticket->window_id);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'cancelled',
            'staff_id' => null,
        ]);
    }

    public function test_paid_ticket_cannot_be_cancelled_by_staff(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester, [
            'status' => 'waiting_release',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($this->recordsStaff)
            ->from(route('records.dashboard'))
            ->post(route('records.cancel', $ticket))
            ->assertRedirect(route('records.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame('waiting_release', $ticket->fresh()->status);
        $this->assertSame('paid', $ticket->fresh()->payment_status);
        $this->assertSame(1, $ticket->fresh()->logs()->count());
    }

    public function test_only_teacher_requests_can_use_waived_payment_method(): void
    {
        $requester = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($requester, [
            'status' => 'at_cashier',
            'window_id' => 2,
            'called_at' => now(),
        ]);

        $this->actingAs($this->cashierStaff)
            ->from(route('cashier.dashboard'))
            ->post(route('cashier.pay', $ticket), [
                'payment_method' => 'waived',
            ])
            ->assertRedirect(route('cashier.dashboard'))
            ->assertSessionHas('error');

        $ticket->refresh();
        $this->assertSame('at_cashier', $ticket->status);
        $this->assertSame('unpaid', $ticket->payment_status);
        $this->assertNull($ticket->payment_method);
    }

    private function makeTicket(User $requester, array $overrides = []): Ticket
    {
        $this->ticketSequence++;

        $ticket = Ticket::create(array_merge([
            'ticket_number' => 'A-TEST-' . str_pad((string) $this->ticketSequence, 3, '0', STR_PAD_LEFT),
            'user_id' => $requester->id,
            'purpose' => 'TOR',
            'status' => 'waiting_records_intake',
            'payment_status' => 'unpaid',
        ], $overrides));

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => null,
            'staff_id' => null,
            'action' => 'created',
            'notes' => null,
        ]);

        return $ticket;
    }
}
