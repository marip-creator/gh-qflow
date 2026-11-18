<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;

class NowServingController extends Controller
{
    public function index()
    {
        // Helper function to map tickets to an array
        $formatTickets = function ($tickets) {
            return $tickets->map(function ($ticket) {
                return [
                    'window' => $ticket->window_id ?? 'N/A',
                    'ticket' => $ticket->display_number ?? $ticket->ticket_number,
                ];
            })->values();
        };

        $records = Ticket::where('status', 'at_records_intake')->get();
        $accounting = Ticket::where('status', 'at_accounting')->get();
        $cashier = Ticket::where('status', 'at_cashier')->get();
        $release = Ticket::where('status', 'at_release')->get();

        return response()->json([
            'records'    => $formatTickets($records),
            'accounting' => $formatTickets($accounting),
            'cashier'    => $formatTickets($cashier),
            'release'    => $formatTickets($release),
            'timestamp'  => now()->format('h:i:s A'),
        ]);
    }
}