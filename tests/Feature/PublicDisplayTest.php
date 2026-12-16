<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_display_page_is_accessible_without_authentication(): void
    {
        $this->get(route('display'))
            ->assertOk()
            ->assertSee('QFlow Public Display')
            ->assertSee('QFlow Now Serving')
            ->assertSee('Records')
            ->assertSee('Accounting')
            ->assertSee('Cashier')
            ->assertSee('Release / Pickup')
            ->assertSee('connection-lost')
            ->assertSee('records-list')
            ->assertSee('accounting-list')
            ->assertSee('cashier-list')
            ->assertSee('release-list');
    }

    public function test_now_serving_api_returns_tickets_in_the_correct_station_groups(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->createTicket($user, 'QF-DISP-001', 'at_records_intake', 2);
        $this->createTicket($user, 'QF-DISP-002', 'at_accounting', 3);
        $this->createTicket($user, 'QF-DISP-003', 'at_cashier', 4);
        $this->createTicket($user, 'QF-DISP-004', 'at_release', 5);

        $this->getJson(route('api.now-serving'))
            ->assertOk()
            ->assertJsonPath('records.0.window', 2)
            ->assertJsonPath('records.0.ticket', 'A-001')
            ->assertJsonPath('accounting.0.window', 3)
            ->assertJsonPath('accounting.0.ticket', 'A-002')
            ->assertJsonPath('cashier.0.window', 4)
            ->assertJsonPath('cashier.0.ticket', 'A-003')
            ->assertJsonPath('release.0.window', 5)
            ->assertJsonPath('release.0.ticket', 'A-004')
            ->assertJsonStructure([
                'records',
                'accounting',
                'cashier',
                'release',
                'timestamp',
            ]);
    }

    public function test_now_serving_api_sorts_tickets_by_window_number(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->createTicket($user, 'QF-DISP-011', 'at_records_intake', 8);
        $this->createTicket($user, 'QF-DISP-012', 'at_records_intake', 2);

        $this->getJson(route('api.now-serving'))
            ->assertOk()
            ->assertJsonPath('records.0.window', 2)
            ->assertJsonPath('records.1.window', 8);
    }

    public function test_now_serving_api_excludes_waiting_completed_and_cancelled_tickets(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->createTicket($user, 'QF-DISP-021', 'waiting_records_intake');
        $this->createTicket($user, 'QF-DISP-022', 'waiting_accounting');
        $this->createTicket($user, 'QF-DISP-023', 'completed');
        $this->createTicket($user, 'QF-DISP-024', 'cancelled');

        $this->getJson(route('api.now-serving'))
            ->assertOk()
            ->assertJsonCount(0, 'records')
            ->assertJsonCount(0, 'accounting')
            ->assertJsonCount(0, 'cashier')
            ->assertJsonCount(0, 'release');
    }

    public function test_now_serving_api_returns_empty_groups_when_no_tickets_are_being_served(): void
    {
        $response = $this->getJson(route('api.now-serving'));

        $response->assertOk()
            ->assertJsonCount(0, 'records')
            ->assertJsonCount(0, 'accounting')
            ->assertJsonCount(0, 'cashier')
            ->assertJsonCount(0, 'release')
            ->assertJsonStructure(['timestamp']);

        $this->assertMatchesRegularExpression(
            '/^\d{2}:\d{2}:\d{2} [AP]M$/',
            $response->json('timestamp')
        );
    }

    public function test_now_serving_api_is_public_and_does_not_require_login(): void
    {
        $this->getJson(route('api.now-serving'))->assertOk();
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
            'payment_status' => 'unpaid',
            'window_id' => $windowId,
        ]);
    }
}
