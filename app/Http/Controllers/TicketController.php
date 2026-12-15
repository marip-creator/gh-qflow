<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\TicketPurpose;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class TicketController extends Controller
{
    /** Roles allowed to view ticket status pages for operational support. */
    private const TICKET_VIEWER_ROLES = ['records', 'accounting', 'cashier', 'admin'];

    public function __construct(protected TicketService $ticketService)
    {
    }

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(Request $request): View
    {
        $validated = $request->validate([
            'purpose' => ['required', 'string', TicketPurpose::validationRule()],
            'notes' => ['required_if:purpose,Others', 'nullable', 'string', 'max:500'],
        ]);

        $ticket = $this->ticketService->createTicket(
            $request->user(),
            $validated['purpose'],
            $validated['notes'] ?? null
        );

        return view('tickets.created', compact('ticket'));
    }

    public function show(string $ticket_number): View
    {
        $ticket = Ticket::where('ticket_number', $ticket_number)->firstOrFail();

        $this->authorizeTicketViewer($ticket);

        $waitEstimate = $this->ticketService->getWaitEstimate($ticket);
        $queuePosition = $waitEstimate['queue_position'];
        $estimatedWait = $waitEstimate['estimated_wait_minutes'];
        $waitEstimateNote = $waitEstimate['note'];

        return view('tickets.status', compact(
            'ticket',
            'queuePosition',
            'estimatedWait',
            'waitEstimateNote'
        ));
    }

    /**
     * Return the current ticket state and live queue estimate for the owner's status page.
     */
    public function state(string $ticket_number): JsonResponse
    {
        $ticket = Ticket::where('ticket_number', $ticket_number)->firstOrFail();

        $this->authorizeTicketViewer($ticket);

        $waitEstimate = $this->ticketService->getWaitEstimate($ticket);

        return response()->json([
            'status' => $ticket->status,
            'terminal' => in_array($ticket->status, ['completed', 'cancelled'], true),
            'queue_position' => $waitEstimate['queue_position'],
            'estimated_wait_minutes' => $waitEstimate['estimated_wait_minutes'],
            'wait_estimate_note' => $waitEstimate['note'],
        ]);
    }

    /**
     * Ensure the ticket status page and its polling endpoint use the same access rule.
     * Owners and operational staff may view a ticket; other requesters may not.
     */
    private function authorizeTicketViewer(Ticket $ticket): void
    {
        $user = Auth::user();

        $isOwner = $user !== null && $ticket->user_id === $user->id;
        $isStaff = $user !== null
            && in_array($user->role, self::TICKET_VIEWER_ROLES, true);

        abort_unless($isOwner || $isStaff, 403);
    }

    // -----------------------------------------------------------------
    // RECORDS: INTAKE
    // -----------------------------------------------------------------

    public function callRecordsIntake(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'window_id' => ['required', 'integer', 'between:1,10'],
        ]);

        $this->ticketService->assertStationAccess(1);

        $ticket = Ticket::where('status', 'waiting_records_intake')
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the intake queue.');
        }

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'at_records_intake',
                1,
                'Called to Records Intake Window ' . $validated['window_id'],
                (int) $validated['window_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Called ticket {$ticket->display_number} to Records Intake Window {$validated['window_id']}."
        );
    }

    public function forwardToAccounting(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'amount_due' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($ticket, $validated) {
                $lockedTicket = Ticket::whereKey($ticket->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedTicket->update(['amount_due' => $validated['amount_due']]);

                $this->ticketService->forwardTicket(
                    $lockedTicket,
                    'waiting_accounting',
                    1,
                    'Fee saved and ticket forwarded to Accounting'
                );
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Ticket {$ticket->display_number} forwarded to Accounting."
        );
    }

    // -----------------------------------------------------------------
    // RECORDS: RELEASE (shares the same 10 physical Records windows)
    // -----------------------------------------------------------------

    public function callRelease(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'window_id' => ['required', 'integer', 'between:1,10'],
        ]);

        $this->ticketService->assertStationAccess(1);

        $ticket = Ticket::where('status', 'waiting_release')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting for release.');
        }

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'at_release',
                1,
                'Called to Records Release Window ' . $validated['window_id'],
                (int) $validated['window_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Called ticket {$ticket->display_number} to Records Release Window {$validated['window_id']}."
        );
    }

    public function completeTicket(Ticket $ticket): RedirectResponse
    {
        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'completed',
                1,
                'Document released and ticket completed'
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Ticket {$ticket->display_number} marked as released and completed."
        );
    }

    // -----------------------------------------------------------------
    // CASHIER
    // -----------------------------------------------------------------

    public function callCashier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'window_id' => ['required', 'integer', 'between:1,5'],
        ]);

        $this->ticketService->assertStationAccess(3);

        $ticket = Ticket::where('status', 'waiting_cashier')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the payment queue.');
        }

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'at_cashier',
                3,
                'Called to Cashier Window ' . $validated['window_id'],
                (int) $validated['window_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Called ticket {$ticket->display_number} to Cashier Window {$validated['window_id']}."
        );
    }

    public function pay(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,online,waived'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $this->ticketService->assertStationAccess(3);

        if ($validated['payment_method'] === 'waived' && $ticket->user->role !== 'teacher') {
            return back()->with('error', 'Only teacher requests can be waived.');
        }

        try {
            DB::transaction(function () use ($ticket, $validated) {
                $lockedTicket = Ticket::whereKey($ticket->id)
                    ->lockForUpdate()
                    ->firstOrFail();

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

        return back()->with(
            'success',
            "Payment recorded for ticket {$ticket->display_number}. Forwarded to Release queue."
        );
    }

    // -----------------------------------------------------------------
    // ACCOUNTING
    // -----------------------------------------------------------------

    public function callAccounting(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'window_id' => ['required', 'integer', 'between:1,5'],
        ]);

        $this->ticketService->assertStationAccess(2);

        $ticket = Ticket::where('status', 'waiting_accounting')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->first();

        if (!$ticket) {
            return back()->with('error', 'No tickets waiting in the Accounting queue.');
        }

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'at_accounting',
                2,
                'Called to Accounting Window ' . $validated['window_id'],
                (int) $validated['window_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Called ticket {$ticket->display_number} to Accounting Window {$validated['window_id']}."
        );
    }

    public function forwardToCashier(Ticket $ticket): RedirectResponse
    {
        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'waiting_cashier',
                2,
                'Signed and forwarded to Cashier'
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->display_number} forwarded to Cashier.");
    }

    public function returnToRecords(Ticket $ticket): RedirectResponse
    {
        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                'waiting_records_intake',
                2,
                'Returned to Records Intake'
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->display_number} returned to Records Intake.");
    }

    // -----------------------------------------------------------------
    // HOLD, RECALL, AND CANCELLATION
    // -----------------------------------------------------------------

    public function holdTicket(Ticket $ticket): RedirectResponse
    {
        $stationId = $ticket->currentStationId();

        if ($stationId === null || !$ticket->isBeingServed()) {
            return back()->with('error', 'Only a ticket currently being served can be placed on hold.');
        }

        $heldStatus = str_replace('at_', 'held_', $ticket->status);

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                $heldStatus,
                $stationId,
                'Placed on hold (no-show)'
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->display_number} placed on hold.");
    }

    public function recallTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $stationId = $ticket->currentStationId();

        if ($stationId === null || !str_starts_with($ticket->status, 'held_')) {
            return back()->with('error', 'This ticket is not currently on hold.');
        }

        $maxWindow = $stationId === 1 ? 10 : 5;
        $validated = $request->validate([
            'window_id' => ['required', 'integer', 'between:1,' . $maxWindow],
        ]);

        $atStatus = str_replace('held_', 'at_', $ticket->status);

        try {
            $ticket = $this->ticketService->forwardTicket(
                $ticket,
                $atStatus,
                $stationId,
                'Recalled from hold to Window ' . $validated['window_id'],
                (int) $validated['window_id']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Ticket {$ticket->display_number} recalled to Window {$validated['window_id']}."
        );
    }

    public function cancelTicket(Ticket $ticket): RedirectResponse
    {
        try {
            $ticket = $this->ticketService->cancelTicket(
                $ticket,
                'Cancelled by staff: ' . Auth::user()->name
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->display_number} successfully cancelled.");
    }

    public function cancelOwnTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        try {
            $ticket = $this->ticketService->cancelTicket(
                $ticket,
                'Cancelled by requester: ' . $request->user()->name
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Your ticket {$ticket->display_number} has been successfully cancelled.");
    }
}