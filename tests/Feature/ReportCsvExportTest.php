<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_neutralizes_formula_like_text_fields(): void
    {
        $admin = User::factory()->create([
            'name' => '@SUM(1,2)',
            'role' => 'admin',
        ]);

        $requester = User::factory()->create(['role' => 'student']);

        $station = Station::create([
            'name' => '-1+1',
            'is_active' => true,
        ]);

        $ticket = Ticket::create([
            'ticket_number' => '=1+1',
            'user_id' => $requester->id,
            'purpose' => '  +1+2',
            'status' => 'completed',
            'payment_status' => 'unpaid',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => $station->id,
            'staff_id' => $admin->id,
            'action' => '@SUM(1,2)',
            'notes' => "\t=HYPERLINK(\"https://example.test\",\"open\")",
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.csv'));

        $response->assertOk();
        $response->assertDownload();

        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString("'  +1+2", $csv);
        $this->assertStringContainsString("'@SUM(1,2)", $csv);
        $this->assertStringContainsString("'-1+1", $csv);
        $this->assertStringContainsString("'\t=HYPERLINK", $csv);
    }

    public function test_csv_export_preserves_ordinary_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['role' => 'student']);
        $station = Station::create(['name' => 'Records', 'is_active' => true]);

        $ticket = Ticket::create([
            'ticket_number' => 'A-261211-001',
            'user_id' => $requester->id,
            'purpose' => 'TOR',
            'status' => 'completed',
            'payment_status' => 'unpaid',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'station_id' => $station->id,
            'staff_id' => $admin->id,
            'action' => 'completed',
            'notes' => 'Requester received the requested document.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.csv'));

        $response->assertOk();
        $this->assertStringContainsString(
            'Requester received the requested document.',
            $response->streamedContent()
        );
    }
}
