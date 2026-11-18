<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;

class RecordsController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function index()
    {
        $intakeQueue = Ticket::where('status', 'waiting_records_intake')->orderBy('created_at')->get();
        $releaseQueue = Ticket::where('status', 'waiting_release')->orderBy('created_at')->get();
        
        return view('dashboards.records', compact('intakeQueue', 'releaseQueue'));
    }

    public function callNextIntake(Request $request)
    {
        $ticket = Ticket::where('status', 'waiting_records_intake')->orderBy('created_at')->first();
        if (!$ticket) return back()->with('error', 'No tickets in intake queue.');

        $windowId = $request->input('window_id', 1); // Default window 1
        $this->ticketService->forwardTicket($ticket, 'at_records_intake', 1, null, $windowId);
        return back()->with('success', "Called {$ticket->display_number}");
    }

    public function callNextRelease(Request $request)
    {
        $ticket = Ticket::where('status', 'waiting_release')->orderBy('created_at')->first();
        if (!$ticket) return back()->with('error', 'No tickets in release queue.');

        $windowId = $request->input('window_id', 1);
        $this->ticketService->forwardTicket($ticket, 'at_release', 1, null, $windowId);
        return back()->with('success', "Called {$ticket->display_number} for release");
    }

    public function enterFee(Request $request, Ticket $ticket)
    {
        $request->validate(['amount' => 'required|numeric|min:0']);
        $ticket->update(['amount_due' => $request->amount]);
        return back()->with('success', 'Fee updated.');
    }

    public function forwardToAccounting(Request $request, Ticket $ticket)
    {
        // If the staff typed a fee, save it before forwarding
        if ($request->has('amount') && $request->amount !== null) {
            $ticket->update(['amount_due' => $request->amount]);
        }

        $this->ticketService->forwardTicket($ticket, 'waiting_accounting', 1);
        return back()->with('success', 'Forwarded to Accounting.');
    }

    public function cancelTicket(Request $request, Ticket $ticket)
    {
        $reason = $request->input('reason', 'Cancelled by Records');
        $this->ticketService->cancelTicket($ticket, $reason);
        return back()->with('success', 'Ticket cancelled.');
    }

    public function markReleased(Ticket $ticket)
    {
        // Release to completed
        $this->ticketService->forwardTicket($ticket, 'completed', 1);
        return back()->with('success', 'Ticket completed and released.');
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