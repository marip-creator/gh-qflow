<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class NowServingController extends Controller
{
    public function index(): JsonResponse
    {
        // The public display polls every four seconds. Retrieve all serving
        // stages in one indexed query rather than issuing one query per stage.
        $servingTickets = Ticket::query()
            ->whereIn('status', [
                'at_records_intake',
                'at_accounting',
                'at_cashier',
                'at_release',
            ])
            ->orderBy('window_id')
            ->get(['status', 'window_id', 'ticket_number']);

        $formatTickets = static function (EloquentCollection $tickets): Collection {
            return $tickets->map(static function (Ticket $ticket): array {
                return [
                    'window' => $ticket->window_id,
                    'ticket' => $ticket->display_number,
                ];
            })->values();
        };

        // Release is shown separately for students, but occupies a Records window.
        return response()->json([
            'records' => $formatTickets($servingTickets->where('status', 'at_records_intake')),
            'accounting' => $formatTickets($servingTickets->where('status', 'at_accounting')),
            'cashier' => $formatTickets($servingTickets->where('status', 'at_cashier')),
            'release' => $formatTickets($servingTickets->where('status', 'at_release')),
            'timestamp' => now()->format('h:i:s A'),
        ]);
    }
}