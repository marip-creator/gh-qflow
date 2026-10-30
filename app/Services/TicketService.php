<?php

namespace App\Services;

use App\Models\QueueSequence;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketService
{
    /**
     * Allowed state transitions. Every entry lists where that state can go next.
     */
    protected array $transitions = [
        'pending'            => ['waiting_records', 'cancelled'],
        'waiting_records'    => ['at_records', 'cancelled'],
        'at_records'         => ['waiting_accounting', 'cancelled'],
        'waiting_accounting' => ['at_accounting', 'cancelled'],
        'at_accounting'      => ['waiting_cashier', 'waiting_records', 'cancelled'],
        'waiting_cashier'    => ['at_cashier', 'cancelled'],
        'at_cashier'         => ['waiting_release', 'waiting_accounting', 'cancelled'],
        'waiting_release'    => ['at_release', 'cancelled'],
        'at_release'         => ['completed', 'cancelled'],
        'completed'          => [],
        'cancelled'          => [],
    ];

    /**
     * Generate the next ticket number for today (A-001, A-002, ...).
     * Uses a row-level lock to prevent duplicate numbers on concurrent requests.
     */
    public function generateTicketNumber(): string
    {
        return DB::transaction(function () {
            $today = now()->toDateString();

            $sequence = QueueSequence::whereNull('station_id')
                ->where('date', $today)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = QueueSequence::create([
                    'station_id' => null,
                    'date'       => $today,
                    'last_number' => 0,
                ]);
            }

            $sequence->increment('last_number');

            return 'A-' . str_pad((string) $sequence->last_number, 3, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Create a new ticket for the given user, put it in the Records queue,
     * and write the initial "created" log entry.
     */
    public function createTicket(User $user, string $purpose, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($user, $purpose, $notes) {
            $ticket = Ticket::create([
                'ticket_number'  => $this->generateTicketNumber(),
                'user_id'        => $user->id,
                'purpose'        => $purpose,
                'status'         => 'waiting_records',
                'payment_status' => 'unpaid',
            ]);

            TicketLog::create([
                'ticket_id'  => $ticket->id,
                'station_id' => null,
                'staff_id'   => null,
                'action'     => 'created',
                'notes'      => $notes,
            ]);

            return $ticket;
        });
    }

    /**
     * Forward a ticket to the next status and log the action.
     * Throws if the transition isn't allowed by the state machine.
     */
    public function forwardTicket(
        Ticket $ticket,
        string $nextStatus,
        ?int $stationId = null,
        ?string $notes = null
    ): Ticket {
        if (!$this->isValidTransition($ticket->status, $nextStatus)) {
            throw new InvalidArgumentException(
                "Invalid transition: {$ticket->status} → {$nextStatus}"
            );
        }

        return DB::transaction(function () use ($ticket, $nextStatus, $stationId, $notes) {
            $ticket->update(['status' => $nextStatus]);

            TicketLog::create([
                'ticket_id'  => $ticket->id,
                'station_id' => $stationId,
                'staff_id'   => Auth::id(),
                'action'     => $nextStatus,
                'notes'      => $notes,
            ]);

            return $ticket->fresh();
        });
    }

    /**
     * Cancel a ticket with a reason.
     */
    public function cancelTicket(Ticket $ticket, string $reason): Ticket
    {
        return $this->forwardTicket($ticket, 'cancelled', $ticket->currentStationId(), $reason);
    }

    /**
     * Update a ticket's status directly (same as forward, but a clearer API name
     * when the caller already knows the target status).
     */
    public function updateStatus(Ticket $ticket, string $newStatus, ?string $notes = null): Ticket
    {
        return $this->forwardTicket($ticket, $newStatus, $ticket->currentStationId(), $notes);
    }

    /**
     * Number of tickets ahead of this one in its current waiting queue.
     * Returns 0 for tickets that are being served, completed, or cancelled.
     */
    public function getQueuePosition(Ticket $ticket, ?int $stationId = null): int
    {
        if (!$ticket->isInQueue()) {
            return 0;
        }

        return Ticket::where('status', $ticket->status)
            ->where('created_at', '<', $ticket->created_at)
            ->count();
    }

    /**
     * Estimated wait in minutes for a station, based on the average processing
     * time of the last 20 completed transactions at that station.
     * Falls back to 3 minutes per ticket if there isn't enough history.
     */
    public function getEstimatedWait(int $stationId): int
    {
        $statusKey = $this->waitingStatusFor($stationId);
        if (!$statusKey) {
            return 0;
        }

        $queueLength = Ticket::where('status', $statusKey)->count();
        if ($queueLength === 0) {
            return 0;
        }

        $avgSeconds = $this->computeAvgProcessingSeconds($stationId) ?? 180;

        return (int) ceil(($avgSeconds * $queueLength) / 60);
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    protected function isValidTransition(string $from, string $to): bool
    {
        return in_array($to, $this->transitions[$from] ?? [], true);
    }

    protected function waitingStatusFor(int $stationId): ?string
    {
        return match ($stationId) {
            1 => 'waiting_records',
            2 => 'waiting_accounting',
            3 => 'waiting_cashier',
            default => null,
        };
    }

    protected function enterActionFor(int $stationId): ?string
    {
        return match ($stationId) {
            1 => 'at_records',
            2 => 'at_accounting',
            3 => 'at_cashier',
            default => null,
        };
    }

    protected function computeAvgProcessingSeconds(int $stationId): ?float
    {
        $enterAction = $this->enterActionFor($stationId);
        if (!$enterAction) {
            return null;
        }

        // All statuses that mean "ticket left this station"
        $exitActions = [
            'waiting_records', 'waiting_accounting', 'waiting_cashier',
            'waiting_release', 'completed', 'cancelled',
        ];

        $exitLogs = TicketLog::where('station_id', $stationId)
            ->whereIn('action', $exitActions)
            ->latest('created_at')
            ->take(20)
            ->get();

        $durations = [];
        foreach ($exitLogs as $exit) {
            $enter = TicketLog::where('ticket_id', $exit->ticket_id)
                ->where('action', $enterAction)
                ->first();

            if ($enter && $enter->created_at->lt($exit->created_at)) {
                $diff = $enter->created_at->diffInSeconds($exit->created_at);
                if ($diff > 0) {
                    $durations[] = $diff;
                }
            }
        }

        if (count($durations) < 3) {
            return null;
        }

        return array_sum($durations) / count($durations);
    }
}