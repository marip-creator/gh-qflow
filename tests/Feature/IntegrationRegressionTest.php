<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Station $recordsStation;
    private Station $accountingStation;
    private Station $cashierStation;

    private User $recordsStaff;
    private User $accountingStaff;

    protected function setUp(): void
    {
        parent::setUp();

        // TicketService maps station IDs 1, 2, and 3 to these roles.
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
    }

    public function test_requester_staff_and_public_display_observe_the_same_ticket_progress(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        // Requester creates a ticket through the real application endpoint.
        $this->actingAs($requester)
            ->post(route('tickets.store'), ['purpose' => 'TOR'])
            ->assertOk();

        $ticket = Ticket::where('user_id', $requester->id)->firstOrFail();

        $this->assertSame('waiting_records_intake', $ticket->status);

        // Records calls the ticket. The requester status endpoint and public
        // display should both reflect the updated state.
        $this->actingAs($this->recordsStaff)
            ->post(route('records.call.intake'), ['window_id' => 1])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_records_intake', $ticket->status);

        $this->actingAs($requester)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertOk()
            ->assertJsonPath('status', 'at_records_intake')
            ->assertJsonPath('terminal', false);

        $this->getJson(route('api.now-serving'))
            ->assertOk()
            ->assertJsonPath('records.0.window', 1);

        // Records forwards the same ticket to Accounting.
        $this->actingAs($this->recordsStaff)
            ->post(route('records.forward.accounting', $ticket), [
                'amount_due' => 150,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('waiting_accounting', $ticket->status);

        // Accounting calls it, and both public and requester-facing endpoints
        // must now reflect Accounting rather than Records.
        $this->actingAs($this->accountingStaff)
            ->post(route('accounting.call'), ['window_id' => 2])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('at_accounting', $ticket->status);

        $this->actingAs($requester)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertOk()
            ->assertJsonPath('status', 'at_accounting')
            ->assertJsonPath('terminal', false);

        $this->getJson(route('api.now-serving'))
            ->assertOk()
            ->assertJsonCount(0, 'records')
            ->assertJsonPath('accounting.0.window', 2);

        // Every transition should remain attached to the same ticket record.
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'created',
        ]);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'at_records_intake',
        ]);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'waiting_accounting',
        ]);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'at_accounting',
        ]);
    }

    public function test_ticket_foreign_keys_preserve_audit_integrity_when_staff_account_is_deleted(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $ticket = Ticket::create([
            'ticket_number' => 'QF-INTEGRITY-001',
            'user_id' => $requester->id,
            'purpose' => 'TOR',
            'status' => 'waiting_records_intake',
            'payment_status' => 'unpaid',
        ]);

        $log = TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => $this->recordsStation->id,
            'staff_id' => $this->recordsStaff->id,
            'action' => 'created',
            'notes' => 'Integrity regression test',
        ]);

        $this->recordsStaff->delete();

        $this->assertDatabaseHas('ticket_logs', [
            'id' => $log->id,
            'ticket_id' => $ticket->id,
            'station_id' => $this->recordsStation->id,
            'staff_id' => null,
        ]);

        // Deleting the requester cascades to their tickets, and ticket logs
        // cascade with the ticket as declared by the migrations.
        $requester->delete();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseMissing('ticket_logs', ['id' => $log->id]);
    }

    public function test_database_rejects_duplicate_ticket_numbers(): void
    {
        $requester = User::factory()->create(['role' => 'student']);

        $attributes = [
            'ticket_number' => 'QF-DUPLICATE-001',
            'user_id' => $requester->id,
            'purpose' => 'TOR',
            'status' => 'waiting_records_intake',
            'payment_status' => 'unpaid',
        ];

        Ticket::create($attributes);

        $this->expectException(QueryException::class);

        Ticket::create($attributes);
    }
}
