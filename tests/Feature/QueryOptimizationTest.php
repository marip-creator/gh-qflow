<?php

namespace Tests\Feature;

use App\Models\ChatbotLog;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private int $ticketSelectCount = 0;

    public function test_public_now_serving_uses_one_ticket_select_for_all_four_stages(): void
    {
        $student = User::factory()->create();

        $this->createTicket($student, 'QF-001', 'at_records_intake', 1);
        $this->createTicket($student, 'QF-002', 'at_accounting', 1);
        $this->createTicket($student, 'QF-003', 'at_cashier', 1);
        $this->createTicket($student, 'QF-004', 'at_release', 2);

        $this->watchTicketSelects();

        $response = $this->getJson(route('api.now-serving'));

        $response->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonCount(1, 'accounting')
            ->assertJsonCount(1, 'cashier')
            ->assertJsonCount(1, 'release');

        $this->assertSame(1, $this->ticketSelectCount);
    }

    public function test_admin_station_page_uses_one_grouped_ticket_count_query(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Station::create(['name' => 'Records', 'is_active' => true]);
        Station::create(['name' => 'Accounting', 'is_active' => true]);
        Station::create(['name' => 'Cashier', 'is_active' => true]);

        $this->createTicket($admin, 'QF-011', 'waiting_records_intake');
        $this->createTicket($admin, 'QF-012', 'waiting_release');
        $this->createTicket($admin, 'QF-013', 'at_release', 2);

        // The existing held-state migration widens the MySQL ENUM only.
        // SQLite's original CHECK constraint therefore still rejects held_* values.
        $heldStatusesSupported = DB::getDriverName() === 'mysql';
        if ($heldStatusesSupported) {
            $this->createTicket($admin, 'QF-014', 'held_release');
        }

        $this->createTicket($admin, 'QF-015', 'waiting_accounting');
        $this->createTicket($admin, 'QF-016', 'waiting_cashier');

        $this->watchTicketSelects();

        $response = $this->actingAs($admin)->get(route('admin.stations'));

        $response->assertOk()
            ->assertViewHas('stations', function ($stations): bool {
                $records = $stations->firstWhere('id', 1);
                $accounting = $stations->firstWhere('id', 2);
                $cashier = $stations->firstWhere('id', 3);

                return $records !== null
                    && $records->waiting_count === 2
                    && $records->serving_count === 1
                    && $records->held_count === (DB::getDriverName() === 'mysql' ? 1 : 0)
                    && $records->release_waiting_count === 1
                    && $records->release_serving_count === 1
                    && $records->release_held_count === (DB::getDriverName() === 'mysql' ? 1 : 0)
                    && $accounting?->waiting_count === 1
                    && $cashier?->waiting_count === 1;
            });

        $this->assertSame(1, $this->ticketSelectCount);
    }

    public function test_staff_dashboards_use_one_ticket_select_per_station_page(): void
    {
        $records = User::factory()->create(['role' => 'records']);
        $accounting = User::factory()->create(['role' => 'accounting']);
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->createTicket($records, 'QF-021', 'waiting_records_intake');
        $this->createTicket($records, 'QF-022', 'waiting_release');
        $this->createTicket($accounting, 'QF-023', 'waiting_accounting');
        $this->createTicket($cashier, 'QF-024', 'waiting_cashier');

        $this->watchTicketSelects();
        $this->ticketSelectCount = 0;

        $recordsResponse = $this->actingAs($records)->get(route('records.dashboard'));
        $recordsResponse->assertOk()
            ->assertViewHas('intakeQueue', fn ($queue) => $queue->count() === 1)
            ->assertViewHas('releaseQueue', fn ($queue) => $queue->count() === 1);
        $this->assertSame(1, $this->ticketSelectCount, 'Records dashboard should use one ticket query.');

        $this->ticketSelectCount = 0;
        $accountingResponse = $this->actingAs($accounting)->get(route('accounting.dashboard'));
        $accountingResponse->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->count() === 1);
        $this->assertSame(1, $this->ticketSelectCount, 'Accounting dashboard should use one ticket query.');

        $this->ticketSelectCount = 0;
        $cashierResponse = $this->actingAs($cashier)->get(route('cashier.dashboard'));
        $cashierResponse->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->count() === 1);
        $this->assertSame(1, $this->ticketSelectCount, 'Cashier dashboard should use one ticket query.');
    }

    public function test_admin_dashboard_uses_one_ticket_aggregate_query_and_preserves_kpis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createTicket($admin, 'QF-031', 'waiting_records_intake');
        $this->createTicket($admin, 'QF-032', 'waiting_release');
        $this->createTicket($admin, 'QF-033', 'waiting_accounting');
        $this->createTicket($admin, 'QF-034', 'completed');
        $this->createTicket($admin, 'QF-035', 'cancelled');

        ChatbotLog::create([
            'session_id' => 'test-pending',
            'user_message' => 'Pending question',
            'bot_response' => 'Fallback reply',
            'review_status' => 'pending',
        ]);
        ChatbotLog::create([
            'session_id' => 'test-ambiguous',
            'user_message' => 'Ambiguous question',
            'bot_response' => 'Clarification needed',
            'review_status' => 'ambiguous',
        ]);

        $this->watchTicketSelects();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('totalToday', 5)
            ->assertViewHas('completedToday', 1)
            ->assertViewHas('cancelledToday', 1)
            ->assertViewHas('activeNow', 3)
            ->assertViewHas('stationLoad', [
                'records' => 1,
                'accounting' => 1,
                'cashier' => 0,
                'release' => 1,
            ])
            ->assertViewHas('unansweredCount', 1)
            ->assertViewHas('ambiguousCount', 1);

        $this->assertSame(1, $this->ticketSelectCount);
    }

    private function watchTicketSelects(): void
    {
        DB::listen(function (QueryExecuted $query): void {
            $sql = strtolower(ltrim($query->sql));

            if (str_starts_with($sql, 'select')
                && preg_match('/\bfrom\s+[`"]?tickets[`"]?(?:\s|$)/i', $sql) === 1) {
                $this->ticketSelectCount++;
            }
        });
    }

    private function createTicket(
        User $user,
        string $ticketNumber,
        string $status,
        ?int $windowId = null
    ): Ticket {
        return Ticket::create([
            'ticket_number' => $ticketNumber,
            'user_id' => $user->id,
            'purpose' => 'Certificate request',
            'status' => $status,
            'window_id' => $windowId,
        ]);
    }
}