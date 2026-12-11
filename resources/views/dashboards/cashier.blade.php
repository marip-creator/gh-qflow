<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Cashier Dashboard</h2>
    </x-slot>

    @php
        $servingCashier = $servingCashier ?? collect();
        $queue = $queue ?? collect();
        $heldCashier = $heldCashier ?? collect();

        $occupiedWindows = $servingCashier->pluck('window_id')
            ->filter(fn ($id) => $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $availableWindows = collect(range(1, 5))
            ->diff($occupiedWindows)
            ->values();

        $defaultWindow = (int) old('window_id', $availableWindows->first() ?? 1);
        if (!$availableWindows->contains($defaultWindow)) {
            $defaultWindow = (int) ($availableWindows->first() ?? 1);
        }
    @endphp

    <div class="min-h-screen bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <p class="mb-1 font-semibold">Please correct the following:</p>
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-violet-700 to-indigo-600 shadow-lg">
                <div class="p-6 text-white sm:p-8">
                    <p class="text-sm font-medium text-violet-100">QFlow Cashier Station</p>
                    <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Welcome, {{ Auth::user()->name }}!</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-violet-100 sm:text-base">
                        Process student payments and forward paid requests to the Records Release queue.
                    </p>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800">Payment Queue</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Tickets waiting for cashier processing</p>
                        </div>
                        <form action="{{ route('cashier.call') }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <label for="cashier-window" class="sr-only">Select Cashier Window</label>
                            <select id="cashier-window" name="window_id" required class="rounded-xl border-slate-300 text-sm text-slate-700 focus:border-violet-600 focus:ring-violet-600" {{ $availableWindows->isEmpty() ? 'disabled' : '' }}>
                                @forelse ($availableWindows as $window)
                                    <option value="{{ $window }}" @selected($defaultWindow === (int) $window)>Cashier {{ $window }}</option>
                                @empty
                                    <option value="">All windows occupied</option>
                                @endforelse
                            </select>
                            <button type="submit" {{ $availableWindows->isEmpty() ? 'disabled' : '' }} class="rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                                Call Next
                            </button>
                        </form>
                    </div>

                    <ul class="max-h-[420px] space-y-3 overflow-y-auto pr-1">
                        @forelse ($queue as $ticket)
                            <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <span class="font-mono text-base font-bold text-violet-700">{{ $ticket->display_number }}</span>
                                    <span class="text-xs text-slate-500">{{ $ticket->updated_at?->format('M d, Y h:i A') }}</span>
                                </div>
                                <p class="mt-1 font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                @if (filled($ticket->notes))
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                        <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                    </p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">
                                    Fee: ₱{{ number_format((float) ($ticket->amount_due ?? 0), 2) }}
                                    <span class="mx-1">|</span>
                                    Student: {{ $ticket->user?->name ?? 'N/A' }}
                                </p>
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-sm italic text-slate-400">
                                No tickets waiting in the payment queue.
                            </li>
                        @endforelse
                    </ul>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="mb-5">
                        <h2 class="text-lg font-bold text-slate-800">Currently Serving</h2>
                        <p class="text-xs text-slate-500">Active tickets across Cashier Windows 1–5</p>
                    </div>

                    <div class="space-y-4">
                        @forelse ($servingCashier as $windowId => $serving)
                            <article class="rounded-xl border-2 border-violet-200 bg-white p-4">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-800">
                                        Cashier Window {{ $serving->window_id ?? $windowId }}
                                    </span>
                                    <span class="font-mono text-lg font-bold text-violet-700">{{ $serving->display_number }}</span>
                                </div>
                                <h3 class="text-lg font-extrabold text-slate-900">{{ $serving->purpose }}</h3>
                                @if (filled($serving->notes))
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                        <span class="font-semibold">Request Details:</span> {{ $serving->notes }}
                                    </p>
                                @endif
                                <div class="mt-2 space-y-1 text-sm text-slate-700">
                                    <p>Amount Due: <strong class="text-emerald-700">₱{{ number_format((float) ($serving->amount_due ?? 0), 2) }}</strong></p>
                                    <p class="text-xs text-slate-600">Student: {{ $serving->user?->name ?? 'N/A' }}</p>
                                    @if ($serving->notes)
                                        <p class="text-xs italic text-slate-500">Notes: {{ $serving->notes }}</p>
                                    @endif
                                </div>

                                <div class="mt-4" x-data="{ paymentMethod: 'cash' }">
                                    <form action="{{ route('cashier.pay', $serving) }}" method="POST" class="space-y-3"
                                          data-confirm-title="Record payment and forward ticket?"
                                          data-confirm-message="Confirm that payment has been received or waived, then forward this ticket to Records Release."
                                          data-confirm-label="Mark Paid & Forward"
                                          data-confirm-tone="primary">
                                        @csrf
                                        <div>
                                            <label for="payment-method-{{ $serving->id }}" class="mb-1 block text-sm font-medium text-slate-700">Payment Method</label>
                                            <select id="payment-method-{{ $serving->id }}" name="payment_method" x-model="paymentMethod" required class="w-full rounded-xl border-slate-300 p-2.5 text-sm focus:border-violet-600 focus:ring-violet-600">
                                                <option value="cash">Cash</option>
                                                <option value="online">Online Payment</option>
                                                <option value="waived">Waived</option>
                                            </select>
                                        </div>
                                        <div x-show="paymentMethod === 'online'" x-cloak>
                                            <label for="reference-{{ $serving->id }}" class="mb-1 block text-sm font-medium text-slate-700">Reference Number</label>
                                            <input id="reference-{{ $serving->id }}" type="text" name="reference_number" maxlength="100" placeholder="Enter online transaction reference" class="w-full rounded-xl border-slate-300 p-2.5 text-sm focus:border-violet-600 focus:ring-violet-600">
                                        </div>
                                        <button type="submit" class="w-full rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                                            Mark Paid &amp; Forward to Release
                                        </button>
                                    </form>
                                    <form action="{{ route('cashier.hold', $serving) }}" method="POST" class="mt-3">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl bg-amber-100 px-5 py-2.5 text-sm font-bold text-amber-800 shadow-sm transition hover:bg-amber-200">
                                            Put on Hold (No-Show)
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 py-10 text-center">
                                <p class="text-sm italic text-slate-500">No tickets are currently being served.</p>
                                <p class="mt-1 text-xs text-slate-400">Call a ticket from the queue using an available window.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            @if ($heldCashier->isNotEmpty())
                <section class="rounded-2xl border border-amber-200 bg-amber-50/60 p-6 shadow-sm sm:p-8">
                    <div class="mb-4">
                        <h2 class="text-lg font-bold text-amber-900">Held Cashier Tickets</h2>
                        <p class="text-xs text-amber-800">Recall unpaid tickets to an available Cashier window or cancel them if appropriate.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($heldCashier as $ticket)
                            <article class="flex flex-col justify-between rounded-xl border border-amber-200 bg-white p-4">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-lg font-bold text-amber-700">{{ $ticket->display_number }}</span>
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-[10px] font-bold uppercase text-amber-800">On Hold</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                    @if (filled($ticket->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Fee: ₱{{ number_format((float) ($ticket->amount_due ?? 0), 2) }}</p>
                                    <p class="text-xs text-slate-500">Student: {{ $ticket->user?->name ?? 'N/A' }}</p>
                                </div>
                                <div class="mt-4 space-y-2">
                                    <form action="{{ route('cashier.recall', $ticket) }}" method="POST" class="flex gap-2">
                                        @csrf
                                        <select name="window_id" required class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs" {{ $availableWindows->isEmpty() ? 'disabled' : '' }}>
                                            @forelse ($availableWindows as $window)
                                                <option value="{{ $window }}">Cashier {{ $window }}</option>
                                            @empty
                                                <option value="">No window available</option>
                                            @endforelse
                                        </select>
                                        <button type="submit" {{ $availableWindows->isEmpty() ? 'disabled' : '' }} class="rounded-lg bg-violet-600 px-3 py-2 text-xs font-bold text-white hover:bg-violet-700 disabled:opacity-50">Recall</button>
                                    </form>
                                    <form action="{{ route('cashier.cancel', $ticket) }}" method="POST"
                                          data-confirm-title="Cancel unpaid ticket?"
                                          data-confirm-message="Are you sure you want to cancel this unpaid ticket? This action cannot be undone."
                                          data-confirm-label="Cancel Ticket"
                                          data-confirm-tone="danger">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">Cancel Unpaid Ticket</button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>
    </div>
</x-app-layout>