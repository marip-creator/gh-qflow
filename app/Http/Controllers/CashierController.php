<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;

class CashierController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function index()
    {
        $queue = Ticket::where('status', 'waiting_cashier')->orderBy('created_at')->get();
        return view('dashboards.cashier', compact('queue'));
    }

    public function callNext(Request $request)
    {
        $ticket = Ticket::where('status', 'waiting_cashier')->orderBy('created_at')->first();
        if (!$ticket) return back()->with('error', 'No tickets in queue.');

        $windowId = $request->input('window_id', 5); // Default window 5
        $this->ticketService->forwardTicket($ticket, 'at_cashier', 3, null, $windowId);
        return back()->with('success', "Called {$ticket->display_number}");
    }

    public function markPaidCash(Ticket $ticket)
    {
        $ticket->update(['payment_method' => 'cash', 'payment_status' => 'paid']);
        $this->ticketService->forwardTicket($ticket, 'waiting_release', 3);
        return back()->with('success', 'Marked as paid (Cash). Forwarded to Release.');
    }

    public function markPaidOnline(Request $request, Ticket $ticket)
    {
        $request->validate(['reference' => 'required|string|max:100']);
        
        $ticket->update([
            'payment_method' => 'online', 
            'payment_status' => 'paid',
            'payment_reference' => $request->reference
        ]);
        
        $this->ticketService->forwardTicket($ticket, 'waiting_release', 3);
        return back()->with('success', 'Marked as paid (Online). Forwarded to Release.');
    }

    public function markWaived(Ticket $ticket)
    {
        if ($ticket->user->role !== 'teacher') {
            return back()->with('error', 'Only teacher requests can be waived.');
        }

        $ticket->update(['payment_method' => 'waived', 'payment_status' => 'paid']);
        $this->ticketService->forwardTicket($ticket, 'waiting_release', 3);
        return back()->with('success', 'Marked as Waived. Forwarded to Release.');
    }

    public function returnToAccounting(Request $request, Ticket $ticket)
    {
        $reason = $request->input('reason', 'Returned from Cashier');
        $this->ticketService->forwardTicket($ticket, 'waiting_accounting', 3, $reason);
        return back()->with('success', 'Returned to Accounting.');
    }
}