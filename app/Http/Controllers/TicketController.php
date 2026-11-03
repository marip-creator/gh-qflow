<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\TicketPurpose;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(Request $request): RedirectResponse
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

        return redirect()
            ->route('tickets.show', $ticket->ticket_number)
            ->with('created', true);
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
}