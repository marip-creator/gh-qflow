<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\TicketPurpose;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $validated = $request->validate([
            'purpose' => ['bail', 'required', 'string', 'max:100', TicketPurpose::validationRule()],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'purpose.required' => 'Please select a ticket purpose.',
            'purpose.in' => 'Please select a valid ticket purpose from the list.',
            'notes.max' => 'Notes must not exceed 500 characters.',
        ]);

        $notes = isset($validated['notes']) ? trim($validated['notes']) : null;
        $notes = $notes === '' ? null : $notes;

        $ticket = $this->ticketService->createTicket(
            Auth::user(),
            $validated['purpose'],
            $notes
        );

        return view('tickets.created', compact('ticket'));
    }

    public function show(string $ticket_number): View
    {
        $ticket = Ticket::where('ticket_number', $ticket_number)->firstOrFail();

        $isOwner = $ticket->user_id === Auth::id();
        $isStaff = in_array(Auth::user()->role, ['records', 'accounting', 'cashier', 'admin'], true);

        abort_unless($isOwner || $isStaff, 403);

        $queuePosition = $this->ticketService->getQueuePosition($ticket);
        $estimatedWait = $ticket->currentStationId()
            ? $this->ticketService->getEstimatedWait($ticket->currentStationId())
            : 0;

        return view('tickets.status', compact('ticket', 'queuePosition', 'estimatedWait'));
    }

    // RECORDS: Intake
    public function callRecordsIntake(Request $request): RedirectResponse
    {
        $this->ticketService->assertStationAccess(1);

        if (Ticket::whereIn('status', ['at_records_intake'])->exists()) {
            return back()->with('error', 'Finish or place the current Intake ticket on hold before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_records_intake')
            ->orderBy('created_at')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the intake queue.');
        }

        $this->ticketService->forwardTicket($ticket, 'at_records_intake', 1);

        return back()->with('success', 'Called ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' to Intake.');
    }

    public function forwardToAccounting(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate([
            'amount_due' => ['required', 'numeric', 'min:0'],
        ]);

        $this->ticketService->assertStationAccess(1);

        try {
            DB::transaction(function () use ($ticket, $request) {
                $lockedTicket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
                $lockedTicket->update(['amount_due' => $request->amount_due]);
                $this->ticketService->forwardTicket($lockedTicket, 'waiting_accounting', 1, 'Forwarded to Accounting');
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' forwarded to Accounting.');
    }

    public function cancelTicket(Ticket $ticket): RedirectResponse
    {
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

    // RECORDS: Release
    public function callRelease(Request $request): RedirectResponse
    {
        $this->ticketService->assertStationAccess(1);

        if (Ticket::where('status', 'at_release')->exists()) {
            return back()->with('error', 'Complete or place the current Release ticket on hold before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_release')
            ->orderBy('updated_at')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting for release.');
        }

        $this->ticketService->forwardTicket($ticket, 'at_release', 1);

        return back()->with('success', 'Called ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' to the Release window.');
    }

    public function completeTicket(Ticket $ticket): RedirectResponse
    {
        try {
            $this->ticketService->forwardTicket(
                $ticket,
                'completed',
                1,
                'Document released and ticket completed'
            );

            return back()->with('success', 'Ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' marked as released and completed.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // CASHIER
    public function callCashier(Request $request): RedirectResponse
    {
        $this->ticketService->assertStationAccess(3);

        if (Ticket::where('status', 'at_cashier')->exists()) {
            return back()->with('error', 'Finish or place the current Cashier ticket on hold before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_cashier')
            ->orderBy('updated_at')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the payment queue.');
        }

        $windowId = (int) $request->input('window_id', 1);
        $this->ticketService->forwardTicket($ticket, 'at_cashier', 3, null, $windowId);

        return back()->with('success', 'Called ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' to Cashier.');
    }

    public function pay(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,online,waived'],
            'reference_number' => [
                'nullable',
                'required_if:payment_method,online',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9-]+$/',
            ],
        ]);

        $this->ticketService->assertStationAccess(3);

        if ($validated['payment_method'] !== 'online') {
            $validated['reference_number'] = null;
        }

        if ($validated['payment_method'] === 'waived' && $ticket->user->role !== 'teacher') {
            return back()->with('error', 'Only teacher requests can be waived.');
        }

        try {
            DB::transaction(function () use ($ticket, $validated) {
                $lockedTicket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

                $lockedTicket->update([
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'paid',
                    'payment_reference' => $validated['reference_number'] ?? null,
                ]);

                $this->ticketService->forwardTicket(
                    $lockedTicket,
                    'waiting_release',
                    3,
                    'Payment recorded: ' . $validated['payment_method']
                );
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment recorded and ticket forwarded to Release.');
    }

    // ACCOUNTING
    public function callAccounting(Request $request): RedirectResponse
    {
        $this->ticketService->assertStationAccess(2);

        if (Ticket::where('status', 'at_accounting')->exists()) {
            return back()->with('error', 'Finish or place the current Accounting ticket on hold before calling the next one.');
        }

        $ticket = Ticket::where('status', 'waiting_accounting')
            ->orderBy('updated_at')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the Accounting queue.');
        }

        $this->ticketService->forwardTicket($ticket, 'at_accounting', 2);

        return back()->with('success', 'Called ticket ' . ($ticket->display_number ?? $ticket->ticket_number) . ' to Accounting.');
    }

    public function forwardToCashier(Ticket $ticket): RedirectResponse
    {
        try {
            $this->ticketService->forwardTicket($ticket, 'waiting_cashier', 2, 'Signed and forwarded to Cashier');
            return back()->with('success', 'Ticket forwarded to Cashier.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function returnToRecords(Ticket $ticket): RedirectResponse
    {
        try {
            $this->ticketService->forwardTicket($ticket, 'waiting_records_intake', 2, 'Returned to Records');
            return back()->with('success', 'Ticket returned to Records Intake.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // HOLD AND RECALL
    public function holdTicket(Ticket $ticket): RedirectResponse
    {
        $stationId = $ticket->currentStationId();

        if ($stationId === null || !str_starts_with($ticket->status, 'at_')) {
            return back()->with('error', 'Only a ticket currently being served can be placed on hold.');
        }

        $heldStatus = str_replace('at_', 'held_', $ticket->status);

        try {
            $this->ticketService->forwardTicket($ticket, $heldStatus, $stationId, 'Placed on hold');
            return back()->with('success', 'Ticket placed on hold.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function recallTicket(Ticket $ticket): RedirectResponse
    {
        $stationId = $ticket->currentStationId();

        if ($stationId === null || !str_starts_with($ticket->status, 'held_')) {
            return back()->with('error', 'This ticket is not currently on hold.');
        }

        $atStatus = str_replace('held_', 'at_', $ticket->status);

        if (Ticket::where('status', $atStatus)->exists()) {
            return back()->with('error', 'Finish the current ticket at the window before recalling another one.');
        }

        try {
            $this->ticketService->forwardTicket($ticket, $atStatus, $stationId, 'Recalled from hold');
            return back()->with('success', 'Ticket recalled to the service window.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}