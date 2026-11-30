<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function index()
    {
        $queue = Ticket::where('status', 'waiting_accounting')->orderBy('created_at')->get();
        return view('dashboards.accounting', compact('queue'));
    }

    public function callNext(Request $request)
    {
        $ticket = Ticket::where('status', 'waiting_accounting')->orderBy('created_at')->first();
        if (!$ticket) return back()->with('error', 'No tickets in queue.');

        $windowId = $request->input('window_id', 4); // Default window 4
        $this->ticketService->forwardTicket($ticket, 'at_accounting', 2, null, $windowId);
        return back()->with('success', "Called {$ticket->display_number}");
    }

    public function signAndForward(Ticket $ticket)
    {
        // Amount due was already set by Records, just move to Cashier
        $this->ticketService->forwardTicket($ticket, 'waiting_cashier', 2);
        return back()->with('success', 'Signed and forwarded to Cashier.');
    }

    public function returnToRecords(Request $request, Ticket $ticket)
    {
        $reason = $request->input('reason', 'Returned from Accounting');
        $this->ticketService->forwardTicket($ticket, 'waiting_records_intake', 2, $reason);
        return back()->with('success', 'Returned to Records.');
    }

        public function holdTicket(Request $request, Ticket $ticket)
    {
        // e.g. at_records_intake -> held_records_intake
        $heldStatus = 'held_' . explode('_', $ticket->status)[1]; 
        
        $this->ticketService->forwardTicket($ticket, $heldStatus, $ticket->currentStationId(), 'Moved to hold');
        return back()->with('success', 'Ticket placed on hold.');
    }

    public function recallTicket(Request $request, Ticket $ticket)
    {
        // e.g. held_records_intake -> at_records_intake
        $recallStatus = 'at_' . explode('_', $ticket->status)[1];
        
        $this->ticketService->forwardTicket($ticket, $recallStatus, $ticket->currentStationId(), 'Recalled from hold');
        return back()->with('success', 'Ticket recalled.');
    }
}