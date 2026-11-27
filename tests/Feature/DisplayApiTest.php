<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_now_serving_returns_valid_json_with_tickets_from_multiple_active_windows(): void
    {
        $student = User::factory()->create();

        // Records: two different windows are serving tickets at the same time.
        $recordsWindowOne = $this->createTicket($student, 'QF-001', 'at_records_intake', 1);
        $recordsWindowTwo = $this->createTicket($student, 'QF-002', 'at_records_intake', 2);

        // Other service stages should also be represented in the response.
        $accountingTicket = $this->createTicket($student, 'QF-003', 'at_accounting', 3);
        $cashierTicket = $this->createTicket($student, 'QF-004', 'at_cashier', 4);
        $releaseTicket = $this->createTicket($student, 'QF-005', 'at_release', 1);

        // Waiting tickets are not currently being served and must not appear.
        $this->createTicket($student, 'QF-006', 'waiting_records_intake', 1);
        $this->createTicket($student, 'QF-007', 'waiting_accounting', 3);

        $response = $this->getJson(route('api.now-serving'));

        $response
            ->assertOk()
            ->assertJsonStructure([
                'records' => [
                    '*' => ['window', 'ticket'],
                ],
                'accounting' => [
                    '*' => ['window', 'ticket'],
                ],
                'cashier' => [
                    '*' => ['window', 'ticket'],
                ],
                'release' => [
                    '*' => ['window', 'ticket'],
                ],
                'timestamp',
            ])
            ->assertExactJson([
                'records' => [
                    [
                        'window' => $recordsWindowOne->window_id,
                        'ticket' => $recordsWindowOne->display_number,
                    ],
                    [
                        'window' => $recordsWindowTwo->window_id,
                        'ticket' => $recordsWindowTwo->display_number,
                    ],
                ],
                'accounting' => [
                    [
                        'window' => $accountingTicket->window_id,
                        'ticket' => $accountingTicket->display_number,
                    ],
                ],
                'cashier' => [
                    [
                        'window' => $cashierTicket->window_id,
                        'ticket' => $cashierTicket->display_number,
                    ],
                ],
                'release' => [
                    [
                        'window' => $releaseTicket->window_id,
                        'ticket' => $releaseTicket->display_number,
                    ],
                ],
                'timestamp' => $response->json('timestamp'),
            ]);

        $this->assertMatchesRegularExpression(
            '/^\d{2}:\d{2}:\d{2} [AP]M$/',
            $response->json('timestamp')
        );
    }

    private function createTicket(
        User $user,
        string $ticketNumber,
        string $status,
        ?int $windowId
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
