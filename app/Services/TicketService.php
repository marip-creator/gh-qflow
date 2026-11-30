<?php

namespace App\Services;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        'held_release'            => ['at_release'],
        'completed'               => [],
        'cancelled'               => [],
    ];

    public function generateTicketNumber(): string
    {
        return DB::transaction(function () {
<<<<<<< HEAD
            $now = now();
            $today = $now->toDateString();
            $datePrefix = $now->format('ymd');
=======
            $today = now()->toDateString();
            $datePrefix = now()->format('ymd');
>>>>>>> 20abcc7072a2488d9d114ef4cacae39f32152c21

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

<<<<<<< HEAD
            $nextNumber = (int) DB::table('queue_sequence')
                ->where('date', $today)
                ->value('last_number');

            return 'A-' . $datePrefix . '-'
                . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }, 3);
=======
            if (!$sequence) {
                $sequence = QueueSequence::create([
                    'station_id' => null,
                    'date' => $today,
                    'last_number' => 0,
                ]);
            }

            $sequence->increment('last_number');

            return 'A-' . $datePrefix . '-' . str_pad(
                (string) $sequence->last_number,
                3,
                '0',
                STR_PAD_LEFT
            );
        });
>>>>>>> 20abcc7072a2488d9d114ef4cacae39f32152c21
    }

    public function createTicket(User $user, string $purpose, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($user, $purpose, $notes) {
            $ticket = Ticket::create([
                'ticket_number' => $this->generateTicketNumber(),
                'user_id' => $user->id,
                'purpose' => $purpose,
                'status' => 'waiting_records_intake',
                'payment_status' => 'unpaid',
                'window_id' => null,
            ]);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'station_id' => null,
                'staff_id' => null,
                'action' => 'created',
                'notes' => $notes,
            ]);

            return $ticket;
        });
    }

    /**
     * Ensure the current user is allowed to operate the requested station.
     * Admins may supervise any active station; staff must match both role and station assignment.
     */
    public function assertStationAccess(int $stationId): void
    {
        $user = Auth::user();

        abort_unless($user !== null, 403, 'Authentication is required.');

        $station = Station::findOrFail($stationId);

        abort_unless(
            (bool) $station->is_active,
            403,
            'This station is currently inactive and cannot process tickets.'
        );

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

    /**
     * Confirm that a selected physical window is not currently serving another ticket.
     * Records Intake and Release share the same ten-window pool.
     */
    public function assertWindowAvailable(int $stationId, int $windowId, ?int $ignoreTicketId = null): void
    {
        $maxWindow = match ($stationId) {
            1 => 10,
            2, 3 => 5,
            default => throw new InvalidArgumentException('Invalid station selected.'),
        };

        if ($windowId < 1 || $windowId > $maxWindow) {
            throw new InvalidArgumentException("Select a valid window between 1 and {$maxWindow}.");
        }

        $servingStatuses = match ($stationId) {
            // One shared physical pool for Records Intake and document Release.
            1 => ['at_records_intake', 'at_release'],
            2 => ['at_accounting'],
            3 => ['at_cashier'],
        };

        $query = Ticket::whereIn('status', $servingStatuses)
            ->where('window_id', $windowId);

        if ($ignoreTicketId !== null) {
            $query->where('id', '<>', $ignoreTicketId);
        }

        if ($query->exists()) {
            throw new InvalidArgumentException(
                "Window {$windowId} is already serving another ticket. Please select an available window."
            );
        }
    }

    /**
     * Perform a validated ticket transition and write its audit log atomically.
     * A ticket entering an at_* status must have a selected, available window.
     * Leaving an at_* status releases that window for the next ticket.
     */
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

            if (!$this->isValidTransition($lockedTicket->status, $nextStatus)) {
                throw new InvalidArgumentException(
                    "Invalid transition: {$lockedTicket->status} → {$nextStatus}"
                );
            }

            $operatingStationId = $stationId ?? $lockedTicket->currentStationId();
            $isEnteringService = str_starts_with($nextStatus, 'at_');

            if ($operatingStationId !== null) {
                // Lock the station row so simultaneous calls at the same station
                // cannot both claim the same window.
                Station::whereKey($operatingStationId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertStationAccess($operatingStationId);
            }

            if ($isEnteringService) {
                if ($operatingStationId === null) {
                    throw new InvalidArgumentException('Unable to determine the station for this ticket.');
                }

                if ($windowId === null) {
                    throw new InvalidArgumentException('Select an available window before calling this ticket.');
                }

                $this->assertWindowAvailable($operatingStationId, $windowId, $lockedTicket->id);
            }

            $update = ['status' => $nextStatus];

            if ($isEnteringService) {
                $update['window_id'] = $windowId;

                if (Schema::hasColumn('tickets', 'called_at')) {
                    $update['called_at'] = now();
                }
            } else {
                // A held, queued, completed, or cancelled ticket no longer
                // occupies a service window.
                $update['window_id'] = null;

                if (Schema::hasColumn('tickets', 'called_at')) {
                    $update['called_at'] = null;
                }
            }

            $lockedTicket->update($update);

            TicketLog::create([
                'ticket_id' => $lockedTicket->id,
                'station_id' => $operatingStationId,
                'staff_id' => Auth::id(),
                'action' => $nextStatus,
                'notes' => $notes,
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

            $isPaid = $ticket->payment_status === 'paid'
                || (bool) ($ticket->is_paid ?? false);

            if ($isPaid) {
                throw new InvalidArgumentException(
                    'This ticket cannot be cancelled because payment has already been recorded.'
                );
            }

            $status = $ticket->status;
            $isCancellable = $status === 'pending'
                || str_starts_with($status, 'waiting_')
                || str_starts_with($status, 'at_')
                || str_starts_with($status, 'held_');

            if (!$isCancellable) {
                throw new InvalidArgumentException('This ticket can no longer be cancelled.');
            }

            $stationId = $ticket->currentStationId();
            $actor = Auth::user();
            $isStaff = $actor && in_array($actor->role, [
                'records', 'accounting', 'cashier', 'admin',
            ], true);

            if ($isStaff && $stationId !== null) {
                $this->assertStationAccess($stationId);
            }

            $update = [
                'status' => 'cancelled',
                'window_id' => null,
            ];

            if (Schema::hasColumn('tickets', 'called_at')) {
                $update['called_at'] = null;
            }

            $ticket->update($update);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'station_id' => $stationId,
                'staff_id' => $isStaff ? $actor->id : null,
                'action' => 'cancelled',
                'notes' => $reason,
            ]);

            return $ticket->fresh();
        });
    }

    public function updateStatus(Ticket $ticket, string $newStatus, ?string $notes = null): Ticket
    {
        return $this->forwardTicket(
            $ticket,
            $newStatus,
            $ticket->currentStationId(),
            $notes
        );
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

        $avgSeconds = $this->computeAvgProcessingSeconds($stationId) ?? 600;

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
                ->where('created_at', '<', $exit->created_at)
                ->latest('created_at')
                ->first();

            if ($enter) {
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
