<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\TicketPurpose;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use InvalidArgumentException;

class TicketController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'purpose' => ['required', 'string', TicketPurpose::validationRule()],
            'notes'   => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = $this->ticketService->createTicket(
            Auth::user(),
            $request->purpose,
            $request->notes
        );

        return view('tickets.created', compact('ticket'));
    }

    public function show(string $ticket_number): View
    {
        $ticket = Ticket::where('ticket_number', $ticket_number)->firstOrFail();

        $isOwner = $ticket->user_id === Auth::id();
        $isStaff = in_array(Auth::user()->role, ['records', 'accounting', 'cashier', 'admin']);

        abort_unless($isOwner || $isStaff, 403);

        $queuePosition = $this->ticketService->getQueuePosition($ticket);
        $estimatedWait = $ticket->currentStationId()
            ? $this->ticketService->getEstimatedWait($ticket->currentStationId())
            : 0;

        return view('tickets.status', compact('ticket', 'queuePosition', 'estimatedWait'));
    }

    // --- RECORDS STATION ACTIONS ---
    public function callRecordsIntake(Request $request): RedirectResponse
    {
        if (Ticket::whereIn('status', ['at_records_intake', 'serving_records_intake'])->exists()) {
            return back()->with('error', 'Finish or cancel the current Intake ticket before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_records_intake')->orderBy('created_at')->first();
        if ($ticket) {
            $ticket->status = 'at_records_intake';
            $ticket->save();
            return back()->with('success', "Called ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " to Intake.");
        }
        return back()->with('error', 'No tickets waiting in intake queue.');
    }

    public function forwardToAccounting(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate(['amount_due' => ['required', 'numeric', 'min:0']]);
        
        if (Schema::hasColumn('tickets', 'amount_due')) {
            $ticket->amount_due = $request->amount_due;
        }
        $ticket->status = 'waiting_accounting';
        $ticket->save();

        return back()->with('success', "Ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " forwarded to Accounting with fee ₱{$request->amount_due}.");
    }

    public function cancelTicket(Ticket $ticket): RedirectResponse{
        try {
            $this->ticketService->cancelTicket(
                $ticket,
                'Cancelled by staff: ' . Auth::user()->name
            );

            return back()->with('success', 'Ticket successfully cancelled.');

        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    
    public function cancelOwnTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        // Students may only cancel their own tickets.
        abort_unless($ticket->user_id === $request->user()->id, 403);

        try {
            $this->ticketService->cancelTicket(
                $ticket,
                'Cancelled by requester: ' . $request->user()->name
            );

            return back()->with('success', 'Your ticket has been successfully cancelled.');

        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function callRelease(Request $request): RedirectResponse
    {
        if (Ticket::whereIn('status', ['at_release', 'serving_release'])->exists()) {
            return back()->with('error', 'Complete the current Release ticket before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_release')->orderBy('updated_at')->first();
        if ($ticket) {
            $ticket->status = 'at_release';
            $ticket->save();
            return back()->with('success', "Called ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " to Release window.");
        }
        return back()->with('error', 'No tickets waiting for release.');
    }

    public function completeTicket(Ticket $ticket): RedirectResponse
    {
        $ticket->status = 'completed';
        $ticket->save();
        return back()->with('success', "Ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " marked as released and completed!");
    }

    // --- CASHIER STATION ACTIONS ---
    public function callCashier(Request $request): RedirectResponse
{
    $ticket = Ticket::where('status', 'waiting_cashier')->orderBy('updated_at')->first();
    if ($ticket) {
        $ticket->status = 'at_cashier';
        $ticket->window_id = $request->input('window_id', 1);
        $ticket->save();
        return back()->with('success', "Called ticket {$ticket->ticket_number} to Cashier window.");
    }
    return back()->with('error', 'No tickets waiting in payment queue.');
}

    public function pay(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate([
            'payment_method'   => ['required', 'in:cash,online,waived'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $ticket->status = 'waiting_release';
        $ticket->payment_status = 'paid';

        if (Schema::hasColumn('tickets', 'payment_method')) {
            $ticket->payment_method = $request->payment_method;
        }
        if (Schema::hasColumn('tickets', 'is_paid')) {
            $ticket->is_paid = true;
        }
        if (Schema::hasColumn('tickets', 'reference_number')) {
            $ticket->reference_number = $request->reference_number;
        }
        
        $ticket->save();

        return back()->with('success', "Payment recorded for ticket " . ($ticket->display_number ?? $ticket->ticket_number) . ". Forwarded to Release queue.");
    }

    // --- ACCOUNTING STATION ACTIONS ---
    public function callAccounting(Request $request): RedirectResponse
    {
        if (Ticket::where('status', 'at_accounting')->exists()) {
            return back()->with('error', 'Finish the current Accounting ticket before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_accounting')->orderBy('updated_at')->first();
        if ($ticket) {
            $ticket->status = 'at_accounting';
            $ticket->save();
            return back()->with('success', "Called ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " to Accounting.");
        }
        return back()->with('error', 'No tickets waiting in accounting queue.');
    }

    public function forwardToCashier(Ticket $ticket): RedirectResponse
    {
        $ticket->status = 'waiting_cashier';
        $ticket->save();
        return back()->with('success', "Ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " signed and forwarded to Cashier queue.");
    }

    public function returnToRecords(Ticket $ticket): RedirectResponse
    {
        $ticket->status = 'waiting_records_intake';
        $ticket->save();
        return back()->with('success', "Ticket " . ($ticket->display_number ?? $ticket->ticket_number) . " returned to Records Intake.");
    }

        // --- HOLD & RECALL ACTIONS ---
    public function holdTicket(Ticket $ticket): RedirectResponse
    {
        // Converts 'at_records_intake' to 'held_records_intake'
        $heldStatus = str_replace('at_', 'held_', $ticket->status);
        $ticket->status = $heldStatus;
        $ticket->save();

        return back()->with('success', "Ticket {$ticket->display_number} placed on hold.");
    }

        public function recallTicket(Ticket $ticket): RedirectResponse
    {
        // Safely convert 'held_records_intake' back to 'at_records_intake'
        $atStatus = str_replace('held_', 'at_', $ticket->status);

        // Check if there is ALREADY someone at the window
        if (Ticket::where('status', $atStatus)->exists()) {
            return back()->with('error', 'Finish the current ticket at the window before recalling another one.');
        }

        $ticket->status = $atStatus;
        $ticket->save();

        return back()->with('success', "Ticket {$ticket->display_number} recalled to window.");
    }
}