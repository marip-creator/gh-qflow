<?php

namespace App\Services;

use App\Models\QueueSequence;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use App\Support\OfficeDirectory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class TicketService
{
    /** Minimum completed service visits required before historical ETA is trusted. */
    private const MIN_VALID_SERVICE_SAMPLES = 5;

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
            $today = now()->toDateString();
            $datePrefix = now()->format('ymd');

            $sequence = QueueSequence::whereNull('station_id')
                ->where('date', $today)
                ->lockForUpdate()
                ->first();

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
    }

    public function createTicket(User $user, string $purpose, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($user, $purpose, $notes) {
            $ticket = Ticket::create([
                'ticket_number' => $this->generateTicketNumber(),
                'user_id' => $user->id,
                'purpose' => $purpose,
                'notes' => $notes,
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

    /**
     * Return a 1-based FIFO position for a ticket in its current waiting queue.
     * Intake uses ticket creation time; downstream queues use the time the
     * ticket most recently entered that queue (updated_at).
     */
    public function getQueuePosition(Ticket $ticket): int
    {
        if (!$ticket->isInQueue()) {
            return 0;
        }

        $stage = $this->waitingStageFor($ticket->status);

        if (!$stage) {
            return 0;
        }

        $orderColumn = $stage['queue_order_column'];
        $ticketOrderValue = $ticket->{$orderColumn};

        $ticketsAhead = Ticket::query()
            ->where('status', $ticket->status)
            ->where(function ($query) use ($orderColumn, $ticketOrderValue, $ticket) {
                $query->where($orderColumn, '<', $ticketOrderValue)
                    ->orWhere(function ($tieQuery) use ($orderColumn, $ticketOrderValue, $ticket) {
                        $tieQuery->where($orderColumn, '=', $ticketOrderValue)
                            ->where('id', '<', $ticket->id);
                    });
            })
            ->count();

        return $ticketsAhead + 1;
    }

    /**
     * Estimate how long this particular queued ticket may wait before service.
     *
     * The estimate uses the median of up to 20 recent completed active-service
     * durations. Held intervals are paused and resumed from ticket-log events;
     * cancelled or unfinished service visits are excluded. Active segments count
     * only time inside the published weekly office schedule.
     * At least five valid completed visits are required before using history;
     * otherwise a 10-minute baseline is used. Active service tickets are used as a rough proxy for
     * concurrently operating windows because staff shift availability is not
     * currently recorded by the system.
     */
    public function getWaitEstimate(Ticket $ticket): array
    {
        $stage = $this->waitingStageFor($ticket->status);

        if (!$stage || !$ticket->isInQueue()) {
            return [
                'queue_position' => null,
                'estimated_wait_minutes' => null,
                'average_service_minutes' => null,
                'active_service_channels' => 0,
                'currently_busy_channels' => 0,
                'sample_count' => 0,
                'used_fallback' => false,
                'note' => 'A waiting-time estimate is available while your ticket is in a queue.',
            ];
        }

        $queuePosition = $this->getQueuePosition($ticket);
        $station = Station::find($stage['station_id']);

        if (!$station || !(bool) $station->is_active) {
            return [
                'queue_position' => $queuePosition,
                'estimated_wait_minutes' => null,
                'average_service_minutes' => null,
                'active_service_channels' => 0,
                'currently_busy_channels' => 0,
                'sample_count' => 0,
                'used_fallback' => false,
                'note' => 'This station is currently unavailable. A numeric waiting-time estimate will appear when the station is active.',
            ];
        }

        if (!OfficeDirectory::isOpenAt()) {
            return [
                'queue_position' => $queuePosition,
                'estimated_wait_minutes' => null,
                'average_service_minutes' => null,
                'active_service_channels' => 0,
                'currently_busy_channels' => 0,
                'sample_count' => 0,
                'used_fallback' => false,
                'note' => 'The office is currently outside its posted operating hours. The queue will be served during the next operating period; holiday and special schedules may differ.',
            ];
        }

        [$typicalSeconds, $sampleCount] = $this->computeMedianServiceSeconds($stage);
        $usedFallback = $typicalSeconds === null;
        $typicalSeconds = $typicalSeconds ?? 600;

        $busyServiceChannels = $this->getBusyServiceChannelCount($stage);
        $activeServiceChannels = max(1, $busyServiceChannels);

        // Estimate time until service begins, not the full time until the
        // request is completed. If no window is currently busy, assume one
        // available channel and count only tickets ahead of this requester.
        if ($busyServiceChannels === 0) {
            $ticketsAhead = max(0, $queuePosition - 1);
            $estimatedMinutes = (int) ceil(($ticketsAhead * $typicalSeconds) / 60);
        } else {
            $serviceWaves = (int) ceil($queuePosition / $busyServiceChannels);
            $estimatedMinutes = (int) ceil(($serviceWaves * $typicalSeconds) / 60);
        }

        return [
            'queue_position' => $queuePosition,
            'estimated_wait_minutes' => max(0, $estimatedMinutes),
            'average_service_minutes' => round($typicalSeconds / 60, 1),
            'active_service_channels' => $activeServiceChannels,
            'currently_busy_channels' => $busyServiceChannels,
            'sample_count' => $sampleCount,
            'used_fallback' => $usedFallback,
            'note' => $usedFallback
                ? 'Using an initial 10-minute service baseline because this queue has limited history. Actual waiting time may vary.'
                : 'Approximate time until service, based on recent service times and currently occupied windows. Actual waiting time may vary.',
        ];
    }

    /**
     * Estimate active parallel capacity from tickets currently occupying
     * windows. Records Intake and Release share the same physical window pool.
     */
    protected function getBusyServiceChannelCount(array $stage): int
    {
        return min(
            $stage['max_channels'],
            Ticket::query()->whereIn('status', $stage['serving_statuses'])->count()
        );
    }

    /**
     * Return the median of recent, completed active-service durations.
     *
     * Each at_* event starts or resumes an active segment. A held_* event
     * closes the current segment without completing the service visit. A
     * later at_* event resumes timing. Only a successful station handoff or
     * completion finalizes a sample; cancellation discards the visit. Each
     * active segment counts only seconds inside the published office schedule,
     * so evenings, overnight periods, Sundays, and closed weekend hours do not
     * inflate the duration. Holidays and special closures are not modeled.
     *
     * @return array{0: ?float, 1: int} [median seconds, valid completed sample count]
     */
    protected function computeMedianServiceSeconds(array $stage): array
    {
        $entryLogs = TicketLog::query()
            ->where('station_id', $stage['station_id'])
            ->where('action', $stage['entry_action'])
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'ticket_id']);

        if ($entryLogs->isEmpty()) {
            return [null, 0];
        }

        $logsByTicket = TicketLog::query()
            ->whereIn('ticket_id', $entryLogs->pluck('ticket_id')->unique())
            ->orderBy('id')
            ->get(['id', 'ticket_id', 'station_id', 'action', 'created_at'])
            ->groupBy('ticket_id');

        $samples = [];

        foreach ($entryLogs->pluck('ticket_id')->unique() as $ticketId) {
            $ticketLogs = $logsByTicket->get($ticketId, collect());

            foreach ($this->completedActiveServiceSamples($ticketLogs, $stage) as $sample) {
                $samples[] = $sample;
            }
        }

        if ($samples === []) {
            return [null, 0];
        }

        // Keep the 20 most recently completed service visits, not the 20
        // largest or smallest durations.
        usort(
            $samples,
            fn (array $left, array $right) => $right['completed_log_id'] <=> $left['completed_log_id']
        );
        $samples = array_slice($samples, 0, 20);
        $durations = array_column($samples, 'duration_seconds');

        if (count($durations) < self::MIN_VALID_SERVICE_SAMPLES) {
            return [null, count($durations)];
        }

        sort($durations, SORT_NUMERIC);
        $sampleCount = count($durations);
        $middleIndex = intdiv($sampleCount, 2);

        if ($sampleCount % 2 === 1) {
            $medianSeconds = $durations[$middleIndex];
        } else {
            $medianSeconds = (
                $durations[$middleIndex - 1] + $durations[$middleIndex]
            ) / 2;
        }

        return [$medianSeconds, $sampleCount];
    }

    /**
     * Reduce one ticket's station-specific log history into completed service
     * visits. A visit can contain multiple active segments separated by holds.
     *
     * @return array<int, array{duration_seconds: int, completed_log_id: int}>
     */
    protected function completedActiveServiceSamples($ticketLogs, array $stage): array
    {
        $samples = [];
        $visitStarted = false;
        $activeSegmentStartedAt = null;
        $activeSeconds = 0;
        $stationId = (int) $stage['station_id'];

        foreach ($ticketLogs as $log) {
            // A ticket has logs for every station it visits. Only transitions
            // recorded by the station being measured belong to this sample.
            if ((int) $log->station_id !== $stationId) {
                continue;
            }

            if ($log->action === $stage['entry_action']) {
                if (!$visitStarted) {
                    $visitStarted = true;
                    $activeSeconds = 0;
                }

                // The first at_* event starts service; later at_* events resume
                // it after a held_* event. Do not reset an already-active span.
                if ($activeSegmentStartedAt === null && $log->created_at) {
                    $activeSegmentStartedAt = $log->created_at;
                }

                continue;
            }

            if ($log->action === $stage['hold_action']) {
                if ($visitStarted && $activeSegmentStartedAt !== null && $log->created_at) {
                    $activeSeconds += OfficeDirectory::operatingSecondsBetween(
                        $activeSegmentStartedAt,
                        $log->created_at
                    );
                    $activeSegmentStartedAt = null;
                }

                continue;
            }

            if ($log->action === 'cancelled') {
                // Cancelled visits are not completed service observations.
                $visitStarted = false;
                $activeSegmentStartedAt = null;
                $activeSeconds = 0;
                continue;
            }

            if (in_array($log->action, $stage['exit_actions'], true)) {
                if ($visitStarted) {
                    if ($activeSegmentStartedAt !== null && $log->created_at) {
                        $activeSeconds += OfficeDirectory::operatingSecondsBetween(
                            $activeSegmentStartedAt,
                            $log->created_at
                        );
                    }

                    if ($activeSeconds > 0) {
                        $samples[] = [
                            'duration_seconds' => $activeSeconds,
                            'completed_log_id' => (int) $log->id,
                        ];
                    }
                }

                // A successful exit completes this service visit. If the
                // ticket later returns to this station, a new visit starts.
                $visitStarted = false;
                $activeSegmentStartedAt = null;
                $activeSeconds = 0;
            }
        }

        // A ticket that is still being served or remains held has no completed
        // visit yet and must not contribute to historical service duration.
        return $samples;
    }

    /**
     * Queue-specific configuration. Records Intake and Release have separate
     * service-time histories, but share the same ten physical service windows.
     */
    protected function waitingStageFor(string $status): ?array
    {
        return match ($status) {
            'waiting_records_intake' => [
                'station_id' => 1,
                'entry_action' => 'at_records_intake',
                'hold_action' => 'held_records_intake',
                'exit_actions' => ['waiting_accounting'],
                'serving_statuses' => ['at_records_intake', 'at_release'],
                'max_channels' => 10,
                'queue_order_column' => 'created_at',
            ],
            'waiting_accounting' => [
                'station_id' => 2,
                'entry_action' => 'at_accounting',
                'hold_action' => 'held_accounting',
                'exit_actions' => ['waiting_cashier', 'waiting_records_intake'],
                'serving_statuses' => ['at_accounting'],
                'max_channels' => 5,
                'queue_order_column' => 'updated_at',
            ],
            'waiting_cashier' => [
                'station_id' => 3,
                'entry_action' => 'at_cashier',
                'hold_action' => 'held_cashier',
                'exit_actions' => ['waiting_release', 'waiting_accounting'],
                'serving_statuses' => ['at_cashier'],
                'max_channels' => 5,
                'queue_order_column' => 'updated_at',
            ],
            'waiting_release' => [
                'station_id' => 1,
                'entry_action' => 'at_release',
                'hold_action' => 'held_release',
                'exit_actions' => ['completed'],
                'serving_statuses' => ['at_records_intake', 'at_release'],
                'max_channels' => 10,
                'queue_order_column' => 'updated_at',
            ],
            default => null,
        };
    }

    protected function isValidTransition(string $from, string $to): bool
    {
        return in_array($to, $this->transitions[$from] ?? [], true);
    }


}