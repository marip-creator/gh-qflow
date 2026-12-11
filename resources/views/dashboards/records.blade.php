<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Records Dashboard</h2>
    </x-slot>

    @php
        $intakeQueue = $intakeQueue ?? collect();
        $releaseQueue = $releaseQueue ?? collect();
        $heldIntake = $heldIntake ?? collect();
        $heldRelease = $heldRelease ?? collect();
        $servingIntake = $servingIntake ?? collect();
        $servingRelease = $servingRelease ?? collect();

        // Records Intake and Release share the same ten physical windows.
        $occupiedRecordsWindows = $servingIntake->pluck('window_id')
            ->merge($servingRelease->pluck('window_id'))
            ->filter(fn ($id) => $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $availableRecordsWindows = collect(range(1, 10))
            ->diff($occupiedRecordsWindows)
            ->values();

        $defaultRecordsWindow = (int) old('window_id', $availableRecordsWindows->first() ?? 1);
        if (!$availableRecordsWindows->contains($defaultRecordsWindow)) {
            $defaultRecordsWindow = (int) ($availableRecordsWindows->first() ?? 1);
        }
    @endphp

    <div class="min-h-screen bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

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

            <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 to-indigo-600 shadow-lg">
                <div class="p-6 text-white sm:p-8">
                    <p class="text-sm font-medium text-blue-100">QFlow Records Station</p>
                    <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Welcome, {{ Auth::user()->name }}!</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">
                        Process initial document requests, verify requirements, and release completed documents.
                    </p>
                </div>
            </section>

            {{-- Intake workflow --}}
            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Records Intake</h2>
                        <p class="mt-1 text-xs text-slate-500">New requests awaiting initial review.</p>
                    </div>
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">
                        {{ $intakeQueue->count() }} Waiting
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-slate-800">Intake Queue</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Oldest requests are listed first.</p>
                            </div>
                            <form action="{{ route('records.call.intake') }}" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label for="intake-window" class="sr-only">Select Records window for Intake</label>
                                <select id="intake-window" name="window_id" required class="rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }}>
                                    @forelse ($availableRecordsWindows as $window)
                                        <option value="{{ $window }}" @selected($defaultRecordsWindow === (int) $window)>Window {{ $window }}</option>
                                    @empty
                                        <option value="">All Records windows occupied</option>
                                    @endforelse
                                </select>
                                <button type="submit" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }} class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    Call Next Intake
                                </button>
                            </form>
                        </div>

                        <ul class="max-h-[360px] space-y-3 overflow-y-auto pr-1">
                            @forelse ($intakeQueue as $ticket)
                                <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-base font-bold text-blue-700">{{ $ticket->display_number }}</span>
                                        <span class="text-xs text-slate-500">{{ $ticket->created_at?->format('M d, Y h:i A') }}</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                    @if (filled($ticket->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $ticket->user?->name ?? 'N/A' }}</p>
                                </li>
                            @empty
                                <li class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-sm italic text-slate-400">No tickets waiting in the intake queue.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-5">
                            <h3 class="font-bold text-slate-800">Currently Serving — Intake</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Tickets being handled at each Records window.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse ($servingIntake as $windowId => $serving)
                                <article class="rounded-xl border-2 border-blue-200 bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">Records Window {{ $serving->window_id ?? $windowId }}</span>
                                        <span class="font-mono text-lg font-bold text-blue-700">{{ $serving->display_number }}</span>
                                    </div>
                                    <h4 class="mt-2 font-bold text-slate-900">{{ $serving->purpose }}</h4>
                                    @if (filled($serving->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $serving->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $serving->user?->name ?? 'N/A' }}</p>
                                    @if ($serving->notes)
                                        <p class="mt-1 text-xs italic text-slate-500">Notes: {{ $serving->notes }}</p>
                                    @endif
                                    <form action="{{ route('records.forward.accounting', $serving) }}" method="POST" class="mt-4 space-y-3">
                                        @csrf
                                        <div>
                                            <label for="amount-{{ $serving->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Amount Due (₱)</label>
                                            <input id="amount-{{ $serving->id }}" type="number" step="0.01" min="0" name="amount_due" value="{{ old('amount_due', $serving->amount_due) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                                        </div>
                                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Save Fee &amp; Forward to Accounting</button>
                                    </form>
                                    <div class="mt-2 grid grid-cols-2 gap-2">
                                        <form action="{{ route('records.hold', $serving) }}" method="POST">
                                            @csrf
                                            <button class="w-full rounded-lg bg-amber-100 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-200">Put on Hold</button>
                                        </form>
                                        <form action="{{ route('records.cancel', $serving) }}" method="POST"
                                              data-confirm-title="Cancel unpaid ticket?"
                                              data-confirm-message="Are you sure you want to cancel this unpaid ticket? This action cannot be undone."
                                              data-confirm-label="Cancel Ticket"
                                              data-confirm-tone="danger">
                                            @csrf
                                            <button class="w-full rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">Cancel Ticket</button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 py-10 text-center text-sm italic text-slate-400">No tickets are currently being served at Intake.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

            {{-- Release workflow --}}
            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Records Release</h2>
                        <p class="mt-1 text-xs text-slate-500">Paid documents ready for pickup. Release shares the same ten physical Records windows.</p>
                    </div>
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800">
                        {{ $releaseQueue->count() }} Waiting
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-slate-800">Release Queue</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Paid requests awaiting document pickup.</p>
                            </div>
                            <form action="{{ route('records.call.release') }}" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label for="release-window" class="sr-only">Select Records window for Release</label>
                                <select id="release-window" name="window_id" required class="rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }}>
                                    @forelse ($availableRecordsWindows as $window)
                                        <option value="{{ $window }}" @selected($defaultRecordsWindow === (int) $window)>Window {{ $window }}</option>
                                    @empty
                                        <option value="">All Records windows occupied</option>
                                    @endforelse
                                </select>
                                <button type="submit" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }} class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Call Next Release</button>
                            </form>
                        </div>

                        <ul class="max-h-[360px] space-y-3 overflow-y-auto pr-1">
                            @forelse ($releaseQueue as $ticket)
                                <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-base font-bold text-indigo-700">{{ $ticket->display_number }}</span>
                                        <span class="text-xs text-slate-500">{{ $ticket->updated_at?->format('M d, Y h:i A') }}</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                    @if (filled($ticket->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $ticket->user?->name ?? 'N/A' }}</p>
                                </li>
                            @empty
                                <li class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-sm italic text-slate-400">No tickets waiting for release.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-5">
                            <h3 class="font-bold text-slate-800">Currently Serving — Release</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Document pickup at Records windows.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse ($servingRelease as $windowId => $serving)
                                <article class="rounded-xl border-2 border-indigo-200 bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-800">Records Window {{ $serving->window_id ?? $windowId }}</span>
                                        <span class="font-mono text-lg font-bold text-indigo-700">{{ $serving->display_number }}</span>
                                    </div>
                                    <h4 class="mt-2 font-bold text-slate-900">{{ $serving->purpose }}</h4>
                                    @if (filled($serving->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $serving->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $serving->user?->name ?? 'N/A' }}</p>
                                    <div class="mt-4 grid grid-cols-2 gap-2">
                                        <form action="{{ route('records.hold', $serving) }}" method="POST">
                                            @csrf
                                            <button class="w-full rounded-lg bg-amber-100 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-200">Put on Hold</button>
                                        </form>
                                        <form action="{{ route('records.complete', $serving) }}" method="POST"
                                              data-confirm-title="Confirm document release?"
                                              data-confirm-message="Confirm that this document has been released to the requester."
                                              data-confirm-label="Mark as Released"
                                              data-confirm-tone="primary">
                                            @csrf
                                            <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">Mark as Released</button>
                                        </form>
                                    </div>
                                    <p class="mt-2 text-[11px] text-slate-500">Paid Release tickets cannot be cancelled.</p>
                                </article>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 py-10 text-center text-sm italic text-slate-400">No tickets are currently being served for Release.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

            {{-- Held tickets --}}
            <section class="space-y-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Held Tickets (No-Show)</h2>
                    <p class="mt-1 text-xs text-slate-500">Recalling a ticket requires selecting an available Records window.</p>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 shadow-sm sm:p-6">
                        <h3 class="mb-4 font-bold text-amber-900">Held Intake Tickets</h3>
                        <div class="space-y-3">
                            @forelse ($heldIntake as $ticket)
                                <article class="rounded-xl border border-amber-200 bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-lg font-bold text-amber-700">{{ $ticket->display_number }}</span>
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-[10px] font-bold uppercase text-amber-800">Intake</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                    @if (filled($ticket->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $ticket->user?->name ?? 'N/A' }}</p>
                                    <div class="mt-4 space-y-2">
                                        <form action="{{ route('records.recall', $ticket) }}" method="POST" class="flex gap-2">
                                            @csrf
                                            <select name="window_id" required class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }}>
                                                @forelse ($availableRecordsWindows as $window)
                                                    <option value="{{ $window }}" @selected($defaultRecordsWindow === (int) $window)>Window {{ $window }}</option>
                                                @empty
                                                    <option value="">No window available</option>
                                                @endforelse
                                            </select>
                                            <button type="submit" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }} class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50">Recall</button>
                                        </form>
                                        <form action="{{ route('records.cancel', $ticket) }}" method="POST"
                                                  data-confirm-title="Cancel unpaid Intake ticket?"
                                                  data-confirm-message="Are you sure you want to cancel this unpaid Intake ticket? This action cannot be undone."
                                                  data-confirm-label="Cancel Ticket"
                                                  data-confirm-tone="danger">
                                            @csrf
                                            <button class="w-full rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">Cancel Unpaid Ticket</button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <p class="rounded-xl border border-dashed border-amber-200 py-8 text-center text-sm italic text-amber-700/70">No Intake tickets are on hold.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 shadow-sm sm:p-6">
                        <h3 class="mb-4 font-bold text-amber-900">Held Release Tickets</h3>
                        <div class="space-y-3">
                            @forelse ($heldRelease as $ticket)
                                <article class="rounded-xl border border-amber-200 bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-lg font-bold text-indigo-700">{{ $ticket->display_number }}</span>
                                        <span class="rounded-full bg-indigo-100 px-2 py-1 text-[10px] font-bold uppercase text-indigo-800">Release</span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->purpose }}</p>
                                    @if (filled($ticket->notes))
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-600">
                                            <span class="font-semibold">Request Details:</span> {{ $ticket->notes }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">Student: {{ $ticket->user?->name ?? 'N/A' }}</p>
                                    <form action="{{ route('records.recall', $ticket) }}" method="POST" class="mt-4 flex gap-2">
                                        @csrf
                                        <select name="window_id" required class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }}>
                                            @forelse ($availableRecordsWindows as $window)
                                                <option value="{{ $window }}" @selected($defaultRecordsWindow === (int) $window)>Window {{ $window }}</option>
                                            @empty
                                                <option value="">No window available</option>
                                            @endforelse
                                        </select>
                                        <button type="submit" {{ $availableRecordsWindows->isEmpty() ? 'disabled' : '' }} class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-700 disabled:opacity-50">Recall for Pickup</button>
                                    </form>
                                    <p class="mt-2 text-[11px] text-slate-500">Paid Release tickets cannot be cancelled.</p>
                                </article>
                            @empty
                                <p class="rounded-xl border border-dashed border-amber-200 py-8 text-center text-sm italic text-amber-700/70">No Release tickets are on hold.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>