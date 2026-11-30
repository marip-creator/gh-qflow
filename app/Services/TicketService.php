<?php

namespace App\Services;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketService
{
    protected array $transitions = [
        'pending'                 => ['waiting_records_intake', 'cancelled'],
        'waiting_records_intake'  => ['at_records_intake', 'cancelled'],
        'at_records_intake'       => ['waiting_accounting', 'held_records_intake', 'cancelled'],
        'held_records_intake'     => ['at_records_intake', 'cancelled'],
        'waiting_accounting'      => ['at_accounting', 'cancelled'],
        'at_accounting'           => ['waiting_cashier', 'waiting_records_intake', 'held_accounting', 'cancelled'],
        'held_accounting'         => ['at_accounting', 'cancelled'],
        'waiting_cashier'         => ['at_cashier', 'cancelled'],
        'at_cashier'              => ['waiting_release', 'waiting_accounting', 'held_cashier', 'cancelled'],
        'held_cashier'            => ['at_cashier', 'cancelled'],
        'waiting_release'         => ['at_release', 'cancelled'],
        'at_release'              => ['completed', 'held_release', 'cancelled'],
        'held_release'            => ['at_release', 'cancelled'],
        'completed'               => [],
        'cancelled'               => [],
    ];

    public function generateTicketNumber(): string
    {
        return DB::transaction(function () {
            $now = now();
            $today = $now->toDateString();
            $datePrefix = $now->format('ymd');

            // The database has a UNIQUE constraint on `date` alone, so the
            // lookup and update must also use `date` alone (not station_id).
            // insertOrIgnore safely handles the case where today's sequence
            // row has already been created by another request.
            DB::table('queue_sequence')->insertOrIgnore([
                'station_id'  => null,
                'date'        => $today,
                'last_number' => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            // Increment in SQL so the counter update itself is atomic.
            DB::table('queue_sequence')
                ->where('date', $today)
                ->increment('last_number', 1, ['updated_at' => $now]);

            $nextNumber = (int) DB::table('queue_sequence')
                ->where('date', $today)
                ->value('last_number');

            return 'A-' . $datePrefix . '-'
                . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }, 3);
    }

    public function createTicket(User $user, string $purpose, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($user, $purpose, $notes) {
            $ticket = Ticket::create([
                'ticket_number'  => $this->generateTicketNumber(),
                'user_id'        => $user->id,
                'purpose'        => $purpose,
                'status'         => 'waiting_records_intake',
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

    public function assertStationAccess(int $stationId): void
    {
        $user = Auth::user();

        abort_unless($user, 403, 'Authentication is required.');

        $station = Station::findOrFail($stationId);

        abort_unless(
            $station->is_active,
            403,
            'This station is currently inactive and cannot process tickets.'
        );

        // Administrators may supervise any active station.
        if ($user->role === 'admin') {
            return;
        }

        $requiredRole = match ($stationId) {
            1 => 'records',
            2 => 'accounting',
            3 => 'cashier',
            default => null,
        };

        abort_unless(
            $requiredRole !== null
                && $user->role === $requiredRole
                && (int) $user->station_id === $stationId,
            403,
            'You are not assigned to this station.'
        );
    }

    public function forwardTicket(
        Ticket $ticket,
        string $nextStatus,
        ?int $stationId = null,
        ?string $notes = null,
        ?int $windowId = null
    ): Ticket {
        return DB::transaction(function () use ($ticket, $nextStatus, $stationId, $notes, $windowId) {
            $lockedTicket = Ticket::whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $operatingStationId = $stationId ?? $lockedTicket->currentStationId();

            if ($operatingStationId !== null) {
                $this->assertStationAccess($operatingStationId);
            }

            if (!$this->isValidTransition($lockedTicket->status, $nextStatus)) {
                throw new InvalidArgumentException(
                    "Invalid transition: {$lockedTicket->status} → {$nextStatus}"
                );
            }

            $update = ['status' => $nextStatus];

            if (str_starts_with($nextStatus, 'at_')) {
                $update['called_at'] = now();
            }

            if ($windowId !== null) {
                $update['window_id'] = $windowId;
            }

            $lockedTicket->update($update);

            TicketLog::create([
                'ticket_id'  => $lockedTicket->id,
                'station_id' => $operatingStationId,
                'staff_id'   => Auth::id(),
                'action'     => $nextStatus,
                'notes'      => $notes,
            ]);

            return $lockedTicket->fresh();
        });
    }

    
    public function cancelTicket(Ticket $ticket, string $reason = 'Cancelled'): Ticket
    {
        return DB::transaction(function () use ($ticket, $reason) {

            $ticket = Ticket::whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Block cancellation if payment has been recorded.
            $isPaid = $ticket->payment_status === 'paid'
                || (bool) ($ticket->is_paid ?? false);

            if ($isPaid) {
                throw new InvalidArgumentException(
                    'This ticket cannot be cancelled because payment has already been recorded.'
                );
            }

            // Allow pending, waiting, currently serving, and held tickets.
            $status = $ticket->status;

            $isCancellable =
                $status === 'pending'
                || str_starts_with($status, 'waiting_')
                || str_starts_with($status, 'at_')
                || str_starts_with($status, 'held_');

            if (!$isCancellable) {
                throw new InvalidArgumentException(
                    'This ticket can no longer be cancelled.'
                );
            }

            // Preserve the station associated with the ticket and enforce
            // station access when a staff member performs the cancellation.
            $stationId = $ticket->currentStationId();
            $actor = Auth::user();

            $isStaff = $actor && in_array($actor->role, [
                'records',
                'accounting',
                'cashier',
                'admin',
            ], true);

            if ($isStaff && $stationId !== null) {
                $this->assertStationAccess($stationId);
            }

            $ticket->update([
                'status' => 'cancelled',
            ]);

            TicketLog::create([
                'ticket_id'  => $ticket->id,
                'station_id' => $stationId,
                'staff_id'   => $isStaff ? $actor->id : null,
                'action'     => 'cancelled',
                'notes'      => $reason,
            ]);

            return $ticket->fresh();
        });
    }


    public function updateStatus(Ticket $ticket, string $newStatus, ?string $notes = null): Ticket
    {
        return $this->forwardTicket($ticket, $newStatus, $ticket->currentStationId(), $notes);
    }

    public function getQueuePosition(Ticket $ticket, ?int $stationId = null): int
    {
        if (!$ticket->isInQueue()) {
            return 0;
        }

        return Ticket::where('status', $ticket->status)
            ->where('created_at', '<', $ticket->created_at)
            ->count();
    }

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

        $avgSeconds = $this->computeAvgProcessingSeconds($stationId) ?? 600; // Default to 10 minutes if no data

        return (int) ceil(($avgSeconds * $queueLength) / 60);
    }

    protected function isValidTransition(string $from, string $to): bool
    {
        return in_array($to, $this->transitions[$from] ?? [], true);
    }

    protected function waitingStatusFor(int $stationId): ?string
    {
        return match ($stationId) {
            1 => 'waiting_records_intake',
            2 => 'waiting_accounting',
            3 => 'waiting_cashier',
            default => null,
        };
    }

    protected function enterActionFor(int $stationId): ?string
    {
        return match ($stationId) {
            1 => 'at_records_intake',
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

        $exitActions = [
            'waiting_records_intake',
            'waiting_accounting',
            'waiting_cashier',
            'waiting_release',
            'completed',
            'cancelled',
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