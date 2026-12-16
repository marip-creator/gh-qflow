<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\OfficeDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketWaitingTimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Manila'));

        Station::create(['name' => 'Records', 'is_active' => true]);
        Station::create(['name' => 'Accounting', 'is_active' => true]);
        Station::create(['name' => 'Cashier', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_intake_queue_position_is_fifo_and_starts_at_one(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $service = app(TicketService::class);

        $this->makeTicket($user, 'WAIT-OLDER', 'waiting_records_intake', '2026-11-30 08:00:00');
        $target = $this->makeTicket($user, 'WAIT-TARGET', 'waiting_records_intake', '2026-11-30 08:05:00');
        $this->makeTicket($user, 'WAIT-LATER', 'waiting_records_intake', '2026-11-30 08:10:00');

        $this->assertSame(2, $service->getQueuePosition($target));
        $this->assertSame(1, $service->getQueuePosition(
            Ticket::where('ticket_number', 'WAIT-OLDER')->firstOrFail()
        ));
    }

    public function test_downstream_queue_position_uses_queue_entry_time_not_ticket_creation_time(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $service = app(TicketService::class);

        $target = $this->makeTicket(
            $user,
            'ACCOUNT-TARGET',
            'waiting_accounting',
            '2026-11-29 08:00:00',
            '2026-11-30 09:00:00'
        );

        // This ticket was created later but entered the Accounting queue earlier.
        $this->makeTicket(
            $user,
            'ACCOUNT-AHEAD',
            'waiting_accounting',
            '2026-11-29 09:00:00',
            '2026-11-30 08:00:00'
        );

        // This ticket was created earlier but entered the queue after the target.
        $this->makeTicket(
            $user,
            'ACCOUNT-BEHIND',
            'waiting_accounting',
            '2026-11-28 08:00:00',
            '2026-11-30 10:00:00'
        );

        $this->assertSame(2, $service->getQueuePosition($target));
    }

    public function test_wait_estimate_uses_stage_specific_history_and_shared_records_capacity(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = Station::findOrFail(1);

        // Intake history is deliberately much longer than Release history.
        foreach ([3600, 3600, 3600, 3600, 3600] as $index => $seconds) {
            $this->recordServiceInterval(
                $user,
                $records->id,
                'at_records_intake',
                'waiting_accounting',
                $seconds,
                $index
            );
        }

        foreach ([300, 360, 360, 420, 480] as $index => $seconds) {
            $this->recordServiceInterval(
                $user,
                $records->id,
                'at_release',
                'completed',
                $seconds,
                $index + 10
            );
        }

        // Records Intake and Release share the same physical window pool.
        $this->makeTicket($user, 'BUSY-INTAKE', 'at_records_intake');
        $this->makeTicket($user, 'BUSY-RELEASE', 'at_release');
        $this->makeTicket($user, 'WAIT-REL-AHEAD1', 'waiting_release');
        $this->makeTicket($user, 'WAIT-REL-AHEAD2', 'waiting_release');
        $target = $this->makeTicket($user, 'WAIT-RELEASE', 'waiting_release');

        $estimate = app(TicketService::class)->getWaitEstimate($target);

        $this->assertSame(3, $estimate['queue_position']);
        $this->assertSame(2, $estimate['active_service_channels']);
        $this->assertSame(2, $estimate['currently_busy_channels']);
        $this->assertSame(12, $estimate['estimated_wait_minutes']);
        $this->assertSame(6.0, $estimate['average_service_minutes']);
        $this->assertSame(5, $estimate['sample_count']);
        $this->assertFalse($estimate['used_fallback']);
    }

    public function test_held_and_cancelled_tickets_are_excluded_and_median_resists_long_outliers(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = Station::findOrFail(1);

        // Successful handoffs: 5, 10, 15, 20, and one long elapsed-time outlier.
        // Its counted duration is capped by the weekly operating windows.
        // The median is 15 minutes, not the arithmetic mean.
        foreach ([300, 600, 900, 1200, 42894] as $index => $seconds) {
            $this->recordServiceInterval(
                $user,
                $records->id,
                'at_records_intake',
                'waiting_accounting',
                $seconds,
                $index + 30
            );
        }

        // These long no-show/held and cancelled intervals must not enter the
        // service-time history at all.
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'held_records_intake',
            1570 * 60,
            40
        );
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'held_records_intake',
            2814 * 60,
            41
        );
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'cancelled',
            900 * 60,
            42
        );

        // One active Records ticket occupies a shared Records window.
        $this->makeTicket($user, 'BUSY-RECORDS-MEDIAN', 'at_records_intake');
        $target = $this->makeTicket($user, 'WAIT-RECORDS-MEDIAN', 'waiting_records_intake');

        $estimate = app(TicketService::class)->getWaitEstimate($target);

        $this->assertSame(1, $estimate['queue_position']);
        $this->assertSame(1, $estimate['currently_busy_channels']);
        $this->assertSame(5, $estimate['sample_count']);
        $this->assertSame(15.0, $estimate['average_service_minutes']);
        $this->assertSame(15, $estimate['estimated_wait_minutes']);
        $this->assertFalse($estimate['used_fallback']);
    }

    public function test_service_time_pauses_on_hold_and_resumes_without_counting_the_pause(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = Station::findOrFail(1);

        // Three completed visits are required before the estimator uses history.
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            5 * 60,
            60
        );

        // Active work is 10 + 5 + 10 = 25 minutes. The gaps between the
        // segments represent a long no-show/overnight pause and must not count.
        $this->recordServiceVisitWithPauses(
            $user,
            $records->id,
            'PAUSE-RESUME-INTAKE',
            [
                ['action' => 'at_records_intake', 'minutes_after_start' => 0],
                ['action' => 'held_records_intake', 'minutes_after_start' => 10],
                ['action' => 'at_records_intake', 'minutes_after_start' => 250],
                ['action' => 'held_records_intake', 'minutes_after_start' => 255],
                ['action' => 'at_records_intake', 'minutes_after_start' => 1695],
                ['action' => 'waiting_accounting', 'minutes_after_start' => 1705],
            ]
        );

        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            40 * 60,
            61
        );
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            60,
            62
        );
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            60 * 60,
            63
        );

        $target = $this->makeTicket($user, 'WAIT-PAUSED-HISTORY', 'waiting_records_intake');
        $estimate = app(TicketService::class)->getWaitEstimate($target);

        // Median of 1, 5, 25, 40, and 60 minutes is 25 minutes. A calculation
        // that counts the held periods would instead produce a much larger result.
        $this->assertSame(5, $estimate['sample_count']);
        $this->assertSame(25.0, $estimate['average_service_minutes']);
        $this->assertFalse($estimate['used_fallback']);
    }

    public function test_ten_minute_baseline_is_used_until_five_valid_samples_exist(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = Station::findOrFail(1);

        // Four valid samples are not enough to switch away from the baseline.
        foreach ([120, 180, 240, 300] as $index => $seconds) {
            $this->recordServiceInterval(
                $user,
                $records->id,
                'at_records_intake',
                'waiting_accounting',
                $seconds,
                70 + $index
            );
        }

        $fourSampleTarget = $this->makeTicket(
            $user,
            'WAIT-FOUR-SAMPLES',
            'waiting_records_intake'
        );
        $fourSampleEstimate = app(TicketService::class)->getWaitEstimate($fourSampleTarget);

        $this->assertSame(4, $fourSampleEstimate['sample_count']);
        $this->assertSame(10.0, $fourSampleEstimate['average_service_minutes']);
        $this->assertTrue($fourSampleEstimate['used_fallback']);

        // The fifth valid sample enables the historical median.
        $this->recordServiceInterval(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            360,
            74
        );

        $fiveSampleTarget = $this->makeTicket(
            $user,
            'WAIT-FIVE-SAMPLES',
            'waiting_records_intake'
        );
        $fiveSampleEstimate = app(TicketService::class)->getWaitEstimate($fiveSampleTarget);

        $this->assertSame(5, $fiveSampleEstimate['sample_count']);
        $this->assertSame(4.0, $fiveSampleEstimate['average_service_minutes']);
        $this->assertFalse($fiveSampleEstimate['used_fallback']);
    }

    public function test_waiting_time_endpoint_returns_live_queue_position_and_estimate(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($user, 'WAIT-LIVE', 'waiting_records_intake');

        $this->actingAs($user)
            ->getJson(route('tickets.state', $ticket->ticket_number))
            ->assertOk()
            ->assertJsonPath('status', 'waiting_records_intake')
            ->assertJsonPath('terminal', false)
            ->assertJsonPath('queue_position', 1)
            ->assertJsonPath('estimated_wait_minutes', 0);
    }

    public function test_office_opening_hours_match_the_published_weekly_schedule(): void
    {
        $this->assertTrue(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-04 16:59:00', 'Asia/Manila')));
        $this->assertFalse(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-04 17:00:00', 'Asia/Manila')));
        $this->assertTrue(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-05 08:00:00', 'Asia/Manila')));
        $this->assertTrue(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-05 11:59:00', 'Asia/Manila')));
        $this->assertFalse(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-05 12:00:00', 'Asia/Manila')));
        $this->assertFalse(OfficeDirectory::isOpenAt(Carbon::parse('2026-12-06 09:00:00', 'Asia/Manila')));
    }

    public function test_operating_seconds_exclude_evenings_overnight_weekends_and_sunday(): void
    {
        // Friday 4 PM to Monday 10 AM includes:
        // Friday 4-5 PM (1 hour), Saturday 8 AM-12 PM (4 hours),
        // Sunday closed, and Monday 8-10 AM (2 hours).
        $start = Carbon::parse('2026-12-04 16:00:00', 'Asia/Manila');
        $end = Carbon::parse('2026-12-07 10:00:00', 'Asia/Manila');

        $this->assertSame(
            7 * 60 * 60,
            OfficeDirectory::operatingSecondsBetween($start, $end)
        );

        $this->assertSame(
            0,
            OfficeDirectory::operatingSecondsBetween(
                Carbon::parse('2026-12-06 08:00:00', 'Asia/Manila'),
                Carbon::parse('2026-12-06 16:00:00', 'Asia/Manila')
            )
        );

        $this->assertSame(
            60 * 60,
            OfficeDirectory::operatingSecondsBetween(
                Carbon::parse('2026-12-05 11:00:00', 'Asia/Manila'),
                Carbon::parse('2026-12-05 13:00:00', 'Asia/Manila')
            )
        );
    }

    public function test_service_history_counts_only_office_hours_for_a_visit_spanning_weekend(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = Station::findOrFail(1);

        // Friday 4 PM to Monday 10 AM is 7 operating hours, not 66 wall-clock hours.
        $this->recordServiceIntervalAt(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            '2026-12-04 16:00:00',
            '2026-12-07 10:00:00',
            'OPEN-HOURS-WEEKEND'
        );
        $this->recordServiceIntervalAt(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            '2026-12-07 08:00:00',
            '2026-12-07 09:00:00',
            'OPEN-HOURS-MONDAY'
        );
        $this->recordServiceIntervalAt(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            '2026-12-08 08:00:00',
            '2026-12-08 09:00:00',
            'OPEN-HOURS-TUESDAY'
        );

        $this->recordServiceIntervalAt(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            '2026-12-09 08:00:00',
            '2026-12-09 09:00:00',
            'OPEN-HOURS-WEDNESDAY'
        );
        $this->recordServiceIntervalAt(
            $user,
            $records->id,
            'at_records_intake',
            'waiting_accounting',
            '2026-12-10 08:00:00',
            '2026-12-10 09:00:00',
            'OPEN-HOURS-THURSDAY'
        );

        $this->makeTicket($user, 'BUSY-OPEN-HOURS', 'at_records_intake');
        $target = $this->makeTicket($user, 'WAIT-OPEN-HOURS', 'waiting_records_intake');

        $estimate = app(TicketService::class)->getWaitEstimate($target);

        // Samples are 420, 60, 60, 60, and 60 minutes; the median is 60 minutes.
        $this->assertSame(5, $estimate['sample_count']);
        $this->assertSame(60.0, $estimate['average_service_minutes']);
        $this->assertSame(60, $estimate['estimated_wait_minutes']);
        $this->assertFalse($estimate['used_fallback']);
    }

    public function test_numeric_wait_estimate_is_suppressed_when_station_is_inactive(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $target = $this->makeTicket($user, 'WAIT-INACTIVE', 'waiting_records_intake');

        Station::whereKey(1)->update(['is_active' => false]);

        $estimate = app(TicketService::class)->getWaitEstimate($target);

        $this->assertSame(1, $estimate['queue_position']);
        $this->assertNull($estimate['estimated_wait_minutes']);
        $this->assertStringContainsString('station is currently unavailable', $estimate['note']);
    }

    public function test_numeric_wait_estimate_is_suppressed_outside_posted_office_hours(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $target = $this->makeTicket($user, 'WAIT-AFTER-HOURS', 'waiting_records_intake');

        Carbon::setTestNow(Carbon::parse('2026-12-01 18:00:00', 'Asia/Manila'));

        $estimate = app(TicketService::class)->getWaitEstimate($target);

        $this->assertSame(1, $estimate['queue_position']);
        $this->assertNull($estimate['estimated_wait_minutes']);
        $this->assertStringContainsString('outside its posted operating hours', $estimate['note']);
    }

    public function test_wait_estimate_is_not_shown_after_ticket_enters_service(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $ticket = $this->makeTicket($user, 'IN-SERVICE', 'at_records_intake');

        $estimate = app(TicketService::class)->getWaitEstimate($ticket);

        $this->assertNull($estimate['queue_position']);
        $this->assertNull($estimate['estimated_wait_minutes']);
    }

    private function makeTicket(
        User $user,
        string $ticketNumber,
        string $status,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ): Ticket {
        $ticket = Ticket::create([
            'ticket_number' => $ticketNumber,
            'user_id' => $user->id,
            'purpose' => 'TOR',
            'status' => $status,
            'payment_status' => 'unpaid',
        ]);

        if ($createdAt !== null || $updatedAt !== null) {
            DB::table('tickets')->where('id', $ticket->id)->update([
                'created_at' => $createdAt ?? $ticket->created_at,
                'updated_at' => $updatedAt ?? $ticket->updated_at,
            ]);
            $ticket->refresh();
        }

        return $ticket;
    }

    private function recordServiceInterval(
        User $user,
        int $stationId,
        string $entryAction,
        string $exitAction,
        int $durationSeconds,
        int $offset
    ): void {
        $ticket = $this->makeTicket(
            $user,
            'H-' . $stationId . '-' . substr(md5($entryAction), 0, 5) . '-' . $offset,
            'completed'
        );

        // Give each fixture a distinct date, beginning at the published
        // opening time. If the date falls on a closed day, move to the next day.
        $startedAt = Carbon::parse('2026-11-02 08:00:00', 'Asia/Manila')->addDays($offset);

        while (!OfficeDirectory::isOpenAt($startedAt)) {
            $startedAt->addDay()->setTime(8, 0, 0);
        }

        $finishedAt = $startedAt->copy()->addSeconds($durationSeconds);

        DB::table('ticket_logs')->insert([
            'ticket_id' => $ticket->id,
            'station_id' => $stationId,
            'staff_id' => null,
            'action' => $entryAction,
            'notes' => null,
            'created_at' => $startedAt->toDateTimeString(),
        ]);

        DB::table('ticket_logs')->insert([
            'ticket_id' => $ticket->id,
            'station_id' => $stationId,
            'staff_id' => null,
            'action' => $exitAction,
            'notes' => null,
            'created_at' => $finishedAt->toDateTimeString(),
        ]);
    }

    private function recordServiceIntervalAt(
        User $user,
        int $stationId,
        string $entryAction,
        string $exitAction,
        string $startedAt,
        string $finishedAt,
        string $ticketNumber
    ): void {
        $ticket = $this->makeTicket($user, $ticketNumber, 'completed');
        $start = Carbon::parse($startedAt, 'Asia/Manila');
        $finish = Carbon::parse($finishedAt, 'Asia/Manila');

        DB::table('ticket_logs')->insert([
            'ticket_id' => $ticket->id,
            'station_id' => $stationId,
            'staff_id' => null,
            'action' => $entryAction,
            'notes' => null,
            'created_at' => $start->toDateTimeString(),
        ]);

        DB::table('ticket_logs')->insert([
            'ticket_id' => $ticket->id,
            'station_id' => $stationId,
            'staff_id' => null,
            'action' => $exitAction,
            'notes' => null,
            'created_at' => $finish->toDateTimeString(),
        ]);
    }

    /**
     * Insert an explicit sequence of start, hold, resume, and successful-exit
     * events for one station visit. The supplied offsets are minutes after
     * the initial start time.
     */
    private function recordServiceVisitWithPauses(
        User $user,
        int $stationId,
        string $ticketNumber,
        array $events
    ): void {
        $ticket = $this->makeTicket($user, $ticketNumber, 'completed');
        $baseTime = Carbon::parse('2026-11-03 08:00:00', 'Asia/Manila');

        foreach ($events as $event) {
            $eventTime = $baseTime->copy()->addMinutes($event['minutes_after_start']);

            DB::table('ticket_logs')->insert([
                'ticket_id' => $ticket->id,
                'station_id' => $stationId,
                'staff_id' => null,
                'action' => $event['action'],
                'notes' => null,
                'created_at' => $eventTime->toDateTimeString(),
            ]);
        }
    }
}