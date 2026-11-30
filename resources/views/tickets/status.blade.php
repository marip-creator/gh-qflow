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
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <span class="block text-xs text-slate-400">Queue Position</span>
                            <span class="text-xl font-bold text-slate-900">#{{ $queuePosition ?? 'N/A' }}</span>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="text-left">
                            <span class="block text-xs text-slate-400">Est. Wait</span>
                            <span class="text-xl font-bold text-blue-600">{{ $estimatedWait ?? 0 }} mins</span>
                        </div>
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

                <div class="pt-8 pb-12">
                    <h4 class="text-sm font-semibold text-slate-700 mb-6">Queue Progress & Routing</h4>
                    <div class="relative flex items-center justify-between max-w-2xl mx-auto">
                        @foreach($steps as $index => $step)
                            @php
                                $isCompleted = $index < $currentIndex;
                                $isCurrent = $index === $currentIndex;
                            @endphp
                            <div class="flex flex-col items-center relative z-10">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full font-bold text-sm transition-all duration-300
                                    {{ $isCompleted ? 'bg-emerald-600 text-white shadow-md shadow-emerald-200' : ($isCurrent ? 'bg-blue-600 text-white ring-4 ring-blue-100 shadow-lg shadow-blue-200 animate-pulse' : 'bg-slate-100 text-slate-400 border border-slate-200') }}">
                                    @if($isCompleted)
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </div>
                                <span class="absolute top-12 text-xs font-semibold whitespace-nowrap {{ $isCurrent ? 'text-blue-600 font-bold' : ($isCompleted ? 'text-emerald-700' : 'text-slate-400') }}">
                                    {{ $step['label'] }}
                                </span>
                            </div>
                            @if(!$loop->last)
                                <div class="flex-1 h-1 mx-2 rounded {{ $index < $currentIndex ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>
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
                    <form
                        action="{{ route('tickets.cancel', $ticket) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to cancel this ticket? This action cannot be undone.');"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 transition"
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

    @if ($ticket->status === 'completed' && $ticket->user_id === auth()->id())
        <div id="ticket-complete-modal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4"
             role="dialog" aria-modal="true" aria-labelledby="ticket-complete-title">
            <div class="w-full max-w-md rounded-2xl bg-white p-7 text-center shadow-2xl">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
                    </svg>
                </div>
                <h3 id="ticket-complete-title" class="mt-4 text-xl font-bold text-slate-900">Transaction Completed!</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Your ticket <strong class="font-mono">{{ $ticket->display_number }}</strong> has been completed.
                    You may now return to your dashboard.
                </p>
                <a href="{{ route('dashboard') }}"
                   class="mt-6 inline-flex w-full justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Go to Dashboard
                </a>
            </div>
        </div>
    @elseif ($ticket->user_id === auth()->id() && !in_array($ticket->status, ['cancelled', 'completed'], true))
        <script>
            // Refresh the owner's status page so the completion popup appears as soon as staff finishes the ticket.
            window.setInterval(() => window.location.reload(), 10000);
        </script>
    @endif

</x-app-layout>