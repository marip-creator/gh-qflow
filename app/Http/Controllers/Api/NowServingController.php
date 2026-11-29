<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class NowServingController extends Controller
{
    public function index(): JsonResponse
    {
        $formatTickets = static function ($tickets) {
            return $tickets->map(static function (Ticket $ticket) {
                return [
                    'window' => $ticket->window_id,
                    'ticket' => $ticket->display_number,
                ];
            })->values();
        };

        $records = Ticket::where('status', 'at_records_intake')
            ->orderBy('window_id')
            ->get();

        $accounting = Ticket::where('status', 'at_accounting')
            ->orderBy('window_id')
            ->get();

        $cashier = Ticket::where('status', 'at_cashier')
            ->orderBy('window_id')
            ->get();

        // Release is shown separately for students, but occupies a Records window.
        $release = Ticket::where('status', 'at_release')
            ->orderBy('window_id')
            ->get();

        return response()->json([
            'records' => $formatTickets($records),
            'accounting' => $formatTickets($accounting),
            'cashier' => $formatTickets($cashier),
            'release' => $formatTickets($release),
            'timestamp' => now()->format('h:i:s A'),
        ]);
    }
}