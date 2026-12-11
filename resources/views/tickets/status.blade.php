<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                Ticket Status: <span class="font-mono text-blue-600">{{ $ticket->display_number }}</span>
            </h2>
            <p class="text-sm text-slate-500">
                Track your real-time queue progress and station routing.
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Ticket Overview Card --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl shadow-slate-200/50">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-slate-100">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Purpose</span>
                        <h3 class="text-lg font-bold text-slate-800 mt-0.5">{{ $ticket->purpose }}</h3>
                        @if (filled($ticket->notes))
                            <div class="mt-2 rounded-lg bg-slate-50 p-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Request Details</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $ticket->notes }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-col items-start gap-1 sm:items-end">
                        <div class="flex items-center gap-4">
                            <div class="text-right">
                                <span class="block text-xs text-slate-400">Queue Position</span>
                                <span
                                    id="ticket-queue-position"
                                    class="text-xl font-bold text-slate-900"
                                    aria-live="polite"
                                >{{ $queuePosition ? '#' . $queuePosition : '—' }}</span>
                            </div>
                            <div class="h-8 w-px bg-slate-200"></div>
                            <div class="text-left">
                                <span class="block text-xs text-slate-400">Est. Until Service</span>
                                <span
                                    id="ticket-estimated-wait"
                                    class="text-xl font-bold text-blue-600"
                                    aria-live="polite"
                                >{{ $estimatedWait === 0 ? 'Next to be called' : ($estimatedWait !== null ? '~' . $estimatedWait . ' mins' : '—') }}</span>
                            </div>
                        </div>
                        <p
                            id="ticket-estimated-wait-note"
                            class="max-w-xs text-right text-[11px] leading-4 text-slate-400"
                            aria-live="polite"
                        >{{ $waitEstimateNote }}</p>
                    </div>
                </div>

                @if ($ticket->status === 'cancelled')
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                        <div class="font-bold text-red-800">
                            Ticket Cancelled
                        </div>
                        <p class="mt-1 text-sm text-red-700">
                            This ticket has been cancelled and is no longer
                            part of the active queue.
                        </p>
                    </div>
                @endif

                {{-- Horizontal Progress Stepper --}}
                @php
                    $steps = [
                        ['key' => 'records', 'label' => 'Records Intake'],
                        ['key' => 'accounting', 'label' => 'Accounting'],
                        ['key' => 'cashier', 'label' => 'Cashier'],
                        ['key' => 'release', 'label' => 'Release'],
                        ['key' => 'done', 'label' => 'Done'],
                    ];

                    $currentStatus = strtolower($ticket->status ?? 'records');
                    $currentIndex = 0;

                    foreach($steps as $index => $step) {
                        if (str_contains($currentStatus, $step['key'])) {
                            $currentIndex = $index;
                            break;
                        }
                    }

                    if (in_array($currentStatus, ['completed', 'done', 'closed'])) {
                        $currentIndex = count($steps) - 1;
                    }
                @endphp

                <div class="pt-8 pb-6 sm:pb-8">
                    <h4 class="text-sm font-semibold text-slate-700 mb-6">Queue Progress & Routing</h4>
                    <div class="flex w-full max-w-2xl mx-auto items-start">
                        @foreach($steps as $index => $step)
                            @php
                                $isCompleted = $index < $currentIndex;
                                $isCurrent = $index === $currentIndex;
                                $mobileLabels = ['Records', 'Acct.', 'Cashier', 'Release', 'Done'];
                            @endphp
                            <div class="flex min-w-0 flex-1 flex-col items-center">
                                <div
                                    class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-full font-bold text-sm transition-all duration-300
                                    {{ $isCompleted ? 'bg-emerald-600 text-white shadow-md shadow-emerald-200' : ($isCurrent ? 'bg-blue-600 text-white ring-4 ring-blue-100 shadow-lg shadow-blue-200 animate-pulse' : 'bg-slate-100 text-slate-400 border border-slate-200') }}"
                                    aria-current="{{ $isCurrent ? 'step' : 'false' }}"
                                >
                                    @if($isCompleted)
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </div>
                                <span class="mt-2 min-h-[2rem] w-full px-0.5 text-center text-[9px] leading-3 font-semibold sm:hidden {{ $isCurrent ? 'text-blue-600 font-bold' : ($isCompleted ? 'text-emerald-700' : 'text-slate-400') }}">
                                    {{ $mobileLabels[$index] }}
                                </span>
                                <span class="mt-2 hidden min-h-[2rem] w-full text-center text-xs leading-4 font-semibold sm:block {{ $isCurrent ? 'text-blue-600 font-bold' : ($isCompleted ? 'text-emerald-700' : 'text-slate-400') }}">
                                    {{ $step['label'] }}
                                </span>
                            </div>
                            @if(!$loop->last)
                                <div class="mt-4 sm:mt-[1.125rem] h-1 min-w-1 flex-1 rounded {{ $index < $currentIndex ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            @if (
                $ticket->user_id === auth()->id() &&
                $ticket->payment_status !== 'paid' &&
                (
                    $ticket->status === 'pending' ||
                    str_starts_with($ticket->status, 'waiting_') ||
                    str_starts_with($ticket->status, 'at_') ||
                    str_starts_with($ticket->status, 'held_')
                )
            )
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <form id="ticket-cancel-form" action="{{ route('tickets.cancel', $ticket) }}" method="POST">
                        @csrf
                        <button
                            type="button"
                            id="ticket-cancel-open"
                            class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 transition focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                            aria-haspopup="dialog"
                            aria-controls="ticket-cancel-modal"
                        >
                            Cancel Ticket
                        </button>
                    </form>
                </div>
            @endif

            {{-- Financial & Payment Info Card --}}
            @php
                $rawMethod = strtolower((string) ($ticket->payment_method ?? ''));
                $hasFee = isset($ticket->amount_due) && (float) $ticket->amount_due > 0;

                if (str_contains($rawMethod, 'cash')) {
                    $paymentMethodLabel = 'Cash';
                } elseif (str_contains($rawMethod, 'online') || str_contains($rawMethod, 'gcash') || str_contains($rawMethod, 'maya')) {
                    $paymentMethodLabel = 'Online';
                } elseif (str_contains($rawMethod, 'waiv') || !$hasFee) {
                    $paymentMethodLabel = 'Waived';
                } else {
                    $paymentMethodLabel = ucfirst($rawMethod);
                }

                $isPaid = !empty($ticket->is_paid)
                    || in_array(strtolower((string) ($ticket->payment_status ?? '')), ['paid', 'completed', 'waived'], true)
                    || strtoupper((string) ($ticket->payment_label ?? '')) === 'PAID'
                    || $paymentMethodLabel === 'Waived';

                $badgeText = $ticket->payment_label ?? ($isPaid ? 'PAID' : 'UNPAID');
                $badgeClasses = $ticket->payment_badge_color
                    ?? ($isPaid
                        ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                        : 'bg-amber-100 text-amber-800 border border-amber-200');
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h4 class="text-sm font-semibold text-slate-800 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Fee & Payment Details
                    </h4>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-slate-100">
                            <span class="text-sm text-slate-500">Amount Due</span>
                            <span class="text-base font-bold text-slate-900">
                                @if($hasFee)
                                    ₱{{ number_format($ticket->amount_due, 2) }}
                                @else
                                    <span class="text-emerald-600 font-semibold">No fee / Waived</span>
                                @endif
                            </span>
                        </div>

                        <div class="flex justify-between items-center py-2 border-b border-slate-100">
                            <span class="text-sm text-slate-500">Payment Method</span>
                            <span class="text-sm font-semibold text-slate-800">
                                {{ $paymentMethodLabel }}
                            </span>
                        </div>

                        <div class="flex justify-between items-center py-2 {{ $paymentMethodLabel === 'Online' && !empty($ticket->payment_reference) ? 'border-b border-slate-100' : '' }}">
                            <span class="text-sm text-slate-500">Payment Status</span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold tracking-wide uppercase {{ $badgeClasses }}">
                                {{ $badgeText }}
                            </span>
                        </div>

                        {{-- Show Reference Number if Paid Online --}}
                        @if($paymentMethodLabel === 'Online' && !empty($ticket->payment_reference))
                            <div class="flex justify-between items-center py-2">
                                <span class="text-sm text-slate-500">Reference #</span>
                                <span class="text-sm font-mono font-bold text-slate-900">
                                    {{ $ticket->payment_reference }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h4 class="text-sm font-semibold text-slate-800 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Payment Instructions
                    </h4>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        @if($hasFee)
                            Please proceed to the <strong>Cashier station</strong> to pay in cash, or complete payment via your online portal gateway. Once verified, your status will update to <strong>Release</strong>.
                        @else
                            This request requires <strong>no fee</strong> or is officially waived. You may skip the cashier and proceed straight to the <strong>Release</strong> counter when ready.
                        @endif
                    </p>
                    <div class="mt-6">
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                            &larr; Return to Student Dashboard
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>


    @php
        $ticketIsTerminal = in_array($ticket->status, ['completed', 'cancelled'], true);
        $isTicketOwner = $ticket->user_id === auth()->id();
    @endphp

    @if ($isTicketOwner)
        {{-- In-app confirmation dialog for requester cancellation. --}}
        <div
            id="ticket-cancel-modal"
            class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ticket-cancel-title"
            aria-describedby="ticket-cancel-description"
            aria-hidden="true"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 sm:p-7">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 9v4" /><path d="M12 17h.01" />
                        <path d="M10.3 3.9 1.8 18.2A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                    </svg>
                </div>
                <h3 id="ticket-cancel-title" class="text-center text-lg font-bold text-slate-900">Cancel this ticket?</h3>
                <p id="ticket-cancel-description" class="mt-2 text-center text-sm leading-6 text-slate-600">
                    Are you sure you want to cancel ticket
                    <span class="font-semibold text-slate-900">{{ $ticket->display_number }}</span>?
                    This action cannot be undone.
                </p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" id="ticket-cancel-dismiss" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Keep Ticket
                    </button>
                    <button type="button" id="ticket-cancel-confirm" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                        Cancel Ticket
                    </button>
                </div>
            </div>
        </div>

        {{-- This modal opens immediately for terminal tickets or when the live watcher detects completion. --}}
        <div
            id="ticket-completion-modal"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4 {{ $ticketIsTerminal ? '' : 'hidden' }}"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ticket-completion-title"
            aria-describedby="ticket-completion-description"
            aria-hidden="{{ $ticketIsTerminal ? 'false' : 'true' }}"
            data-current-status="{{ $ticket->status }}"
            data-state-url="{{ route('tickets.state', ['ticket_number' => $ticket->ticket_number]) }}"
            data-ticket-number="{{ $ticket->display_number }}"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-7 shadow-2xl ring-1 ring-slate-200">
                <div
                    id="ticket-completion-icon"
                    class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full {{ $ticket->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        @if ($ticket->status === 'completed')
                            <path d="M20 6L9 17l-5-5" />
                        @else
                            <path d="M18 6L6 18M6 6l12 12" />
                        @endif
                    </svg>
                </div>

                <h3 id="ticket-completion-title" class="text-center text-xl font-bold text-slate-900">
                    {{ $ticket->status === 'completed' ? 'Your request has been completed!' : 'Your ticket was cancelled' }}
                </h3>
                <p id="ticket-completion-description" class="mt-3 text-center text-sm leading-6 text-slate-600">
                    @if ($ticket->status === 'completed')
                        Ticket <span class="font-semibold text-slate-800">{{ $ticket->display_number }}</span> has been marked as completed. You may return to your dashboard or review the ticket details.
                    @else
                        Ticket <span class="font-semibold text-slate-800">{{ $ticket->display_number }}</span> has been cancelled and is no longer part of the active queue.
                    @endif
                </p>

                <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row">
                    <button
                        type="button"
                        id="ticket-completion-stay"
                        class="inline-flex flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Stay on Ticket Status
                    </button>
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex flex-1 items-center justify-center rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Return to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('ticket-completion-modal');
                if (!modal) return;

                const cancelModal = document.getElementById('ticket-cancel-modal');
                const cancelForm = document.getElementById('ticket-cancel-form');
                const cancelOpenButton = document.getElementById('ticket-cancel-open');
                const cancelDismissButton = document.getElementById('ticket-cancel-dismiss');
                const cancelConfirmButton = document.getElementById('ticket-cancel-confirm');
                let previousFocus = null;
                let cancelSubmitting = false;

                const closeCancelModal = () => {
                    if (!cancelModal) return;
                    cancelModal.classList.add('hidden');
                    cancelModal.classList.remove('flex');
                    cancelModal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('overflow-hidden');
                    previousFocus?.focus();
                };

                const openCancelModal = () => {
                    if (!cancelModal) return;
                    previousFocus = document.activeElement;
                    cancelModal.classList.remove('hidden');
                    cancelModal.classList.add('flex');
                    cancelModal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('overflow-hidden');
                    cancelDismissButton?.focus();
                };

                cancelOpenButton?.addEventListener('click', openCancelModal);
                cancelDismissButton?.addEventListener('click', closeCancelModal);
                cancelModal?.addEventListener('click', (event) => {
                    if (event.target === cancelModal) closeCancelModal();
                });
                cancelConfirmButton?.addEventListener('click', () => {
                    if (cancelSubmitting || !cancelForm) return;
                    cancelSubmitting = true;
                    cancelConfirmButton.disabled = true;
                    cancelConfirmButton.textContent = 'Cancelling...';
                    cancelForm.requestSubmit();
                });

                const title = document.getElementById('ticket-completion-title');
                const description = document.getElementById('ticket-completion-description');
                const stayButton = document.getElementById('ticket-completion-stay');
                const icon = document.getElementById('ticket-completion-icon');
                const ticketNumber = modal.dataset.ticketNumber || 'your ticket';
                const stateUrl = modal.dataset.stateUrl;
                let currentStatus = modal.dataset.currentStatus;
                let pollingTimer = null;

                const isTerminal = (status) => ['completed', 'cancelled'].includes(status);

                const openModal = (status) => {
                    if (status === 'completed') {
                        title.textContent = 'Your request has been completed!';
                        description.textContent = `Ticket ${ticketNumber} has been marked as completed. You may return to your dashboard or review the ticket details.`;
                        icon?.classList.remove('bg-red-100', 'text-red-700');
                        icon?.classList.add('bg-emerald-100', 'text-emerald-700');
                        if (icon) icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5" /></svg>';
                    } else {
                        title.textContent = 'Your ticket was cancelled';
                        description.textContent = `Ticket ${ticketNumber} has been cancelled and is no longer part of the active queue.`;
                        icon?.classList.remove('bg-emerald-100', 'text-emerald-700');
                        icon?.classList.add('bg-red-100', 'text-red-700');
                        if (icon) icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12" /></svg>';
                    }

                    modal.classList.remove('hidden');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('overflow-hidden');
                    stayButton?.focus();

                    if (pollingTimer) {
                        window.clearInterval(pollingTimer);
                        pollingTimer = null;
                    }
                };

                const closeModal = () => {
                    modal.classList.add('hidden');
                    modal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('overflow-hidden');
                };

                stayButton?.addEventListener('click', closeModal);
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) closeModal();
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape') return;
                    if (cancelModal && !cancelModal.classList.contains('hidden')) {
                        closeCancelModal();
                        return;
                    }
                    if (!modal.classList.contains('hidden')) closeModal();
                });

                // Show the modal immediately when the ticket was already completed/cancelled.
                if (isTerminal(currentStatus)) {
                    openModal(currentStatus);
                    return;
                }

                // While the owner watches the page, detect when staff complete or cancel the ticket.
                const checkTicketStatus = async () => {
                    if (document.visibilityState !== 'visible' || !stateUrl) return;

                    try {
                        const response = await fetch(stateUrl, {
                            method: 'GET',
                            credentials: 'same-origin',
                            cache: 'no-store',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!response.ok) {
                            if ([401, 403, 404].includes(response.status)) {
                                window.clearInterval(pollingTimer);
                                pollingTimer = null;
                            }
                            return;
                        }

                        const data = await response.json();

                        // Refresh queue position and estimated wait even when
                        // the ticket status itself has not changed.
                        const queuePosition = document.getElementById('ticket-queue-position');
                        const estimatedWait = document.getElementById('ticket-estimated-wait');
                        const estimateNote = document.getElementById('ticket-estimated-wait-note');

                        if (queuePosition) {
                            queuePosition.textContent = Number.isInteger(data.queue_position) && data.queue_position > 0
                                ? `#${data.queue_position}`
                                : '—';
                        }

                        if (estimatedWait) {
                            estimatedWait.textContent = Number.isInteger(data.estimated_wait_minutes) && data.estimated_wait_minutes >= 0
                                ? (data.estimated_wait_minutes === 0 ? 'Next to be called' : `~${data.estimated_wait_minutes} mins`)
                                : '—';
                        }

                        if (estimateNote && typeof data.wait_estimate_note === 'string') {
                            estimateNote.textContent = data.wait_estimate_note;
                        }

                        if (!data.status || data.status === currentStatus) return;

                        currentStatus = data.status;

                        if (data.terminal || isTerminal(data.status)) {
                            openModal(data.status);
                        } else {
                            // Refresh progress, queue position, and station information after a routing change.
                            window.location.reload();
                        }
                    } catch (error) {
                        // Keep the status page usable during temporary network interruptions.
                        console.warn('Unable to refresh ticket status right now.', error);
                    }
                };

                // Keep requests modest; no polling is done while the browser tab is hidden.
                pollingTimer = window.setInterval(checkTicketStatus, 8000);
            });
        </script>
    @endif

</x-app-layout>