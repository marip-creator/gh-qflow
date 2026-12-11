<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\TicketLog;
use App\Models\User;
use App\Support\CsvFormulaProtection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display filtered audit logs and report summaries.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:50'],
            'ticket_number' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $this->filteredLogs($filters);

        $totalLogs = (clone $query)->count();

        $uniqueTickets = (clone $query)
            ->distinct()
            ->count('ticket_id');

        $completedActions = (clone $query)
            ->where('action', 'completed')
            ->count();

        $cancelledActions = (clone $query)
            ->where('action', 'cancelled')
            ->count();

        $logs = (clone $query)
            ->with(['ticket', 'staff', 'station'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $stations = Station::orderBy('name')->get();

        $staffMembers = User::whereIn('role', [
            'admin',
            'records',
            'accounting',
            'cashier',
        ])->orderBy('name')->get();

        
        $actions = collect([
            'created',
            'at_records_intake',
            'held_records_intake',
            'waiting_accounting',
            'at_accounting',
            'held_accounting',
            'waiting_cashier',
            'at_cashier',
            'held_cashier',
            'waiting_release',
            'at_release',
            'held_release',
            'completed',
            'cancelled',
        ]);

        return view('admin.reports', compact(
            'logs',
            'stations',
            'staffMembers',
            'actions',
            'totalLogs',
            'uniqueTickets',
            'completedActions',
            'cancelledActions',
            'filters'
        ));
    }

    /**
     * Export the currently filtered audit logs to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:50'],
            'ticket_number' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $this->filteredLogs($filters);

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM helps spreadsheet applications display text correctly.
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Log ID',
                'Date and Time',
                'Ticket Number',
                'Purpose',
                'Action',
                'Staff',
                'Station',
                'Notes',
            ]);

            $query
                ->with(['ticket', 'staff', 'station'])
                ->orderBy('id')
                ->chunkById(500, function ($logs) use ($file) {
                    foreach ($logs as $log) {
                        $row = [
                            $log->id,
                            $log->created_at?->format('Y-m-d H:i:s'),
                            $log->ticket?->ticket_number ?? 'N/A',
                            $log->ticket?->purpose ?? 'N/A',
                            $log->action,
                            $log->staff?->name ?? 'System / Requester',
                            $log->station?->name ?? 'System / Unassigned',
                            $log->notes,
                        ];

                        fputcsv(
                            $file,
                            array_map([CsvFormulaProtection::class, 'sanitize'], $row)
                        );
                    }
                });

            fclose($file);
        }, 'qflow_audit_logs_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build the audit-log query using the supplied filters.
     */
    private function filteredLogs(array $filters): Builder
    {
        $query = TicketLog::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['station_id'])) {
            $query->where('station_id', $filters['station_id']);
        }

        if (! empty($filters['staff_id'])) {
            $query->where('staff_id', $filters['staff_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['ticket_number'])) {
            $ticketNumber = $filters['ticket_number'];

            $query->whereHas('ticket', function ($ticketQuery) use ($ticketNumber) {
                $ticketQuery->where(
                    'ticket_number',
                    'like',
                    '%' . $ticketNumber . '%'
                );
            });
        }

        return $query;
    }
}