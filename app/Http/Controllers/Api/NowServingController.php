<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class NowServingController extends Controller
{
    public function index(): JsonResponse
    {
        // The public display polls every four seconds. Retrieve all serving
        // stages in one indexed query rather than issuing one query per stage.
        $ticketsByStatus = Ticket::query()
            ->whereIn('status', [
                'at_records_intake',
                'at_accounting',
                'at_cashier',
                'at_release',
            ])
            ->orderBy('window_id')
            ->get(['status', 'window_id', 'ticket_number'])
            ->groupBy('status');

        $formatTickets = static function (Collection $tickets): Collection {
            return $tickets->map(static function (Ticket $ticket): array {
                return [
                    'window' => $ticket->window_id,
                    'ticket' => $ticket->display_number,
                ];
            })->values();
        };

        // Release is shown separately for students, but occupies a Records window.
        return response()->json([
            'records' => $formatTickets($ticketsByStatus->get('at_records_intake', collect())),
            'accounting' => $formatTickets($ticketsByStatus->get('at_accounting', collect())),
            'cashier' => $formatTickets($ticketsByStatus->get('at_cashier', collect())),
            'release' => $formatTickets($ticketsByStatus->get('at_release', collect())),
            'timestamp' => now()->format('h:i:s A'),
        ]);
    }
}