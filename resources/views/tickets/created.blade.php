<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                Ticket Created Successfully
            </h2>
            <p class="text-sm text-slate-500">
                Your queue ticket has been generated and queued for Records intake.
            </p>
        </div>
    </x-slot>

    @php
        $statusParam = $ticket->ticket_number
            ?? $ticket->display_number
            ?? $ticket->id;
    @endphp

    <div class="py-10">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/50 text-center">

                {{-- Success Icon / Badge --}}
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6L9 17l-5-5"/>
                    </svg>
                </div>

                <h3 class="text-lg font-bold text-slate-800">Your Ticket Number</h3>
                <p class="text-sm text-slate-500 mt-0.5">Please save or note down your number for reference.</p>

                {{-- Large Ticket Number Display --}}
                <div class="my-6 py-6 bg-slate-50 rounded-2xl border border-slate-100">
                    <span class="font-mono text-5xl sm:text-6xl font-black text-blue-600 tracking-tight">
                        {{ $ticket->display_number ?? $ticket->ticket_number ?? $ticket->id }}
                    </span>
                    <div class="mt-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 uppercase tracking-wider">
                        {{ $ticket->purpose }}
                    </div>
                </div>

                {{-- Notice Banner --}}
                <div class="mb-8 rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs sm:text-sm text-amber-800 text-left flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 flex-shrink-0 text-amber-600 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>
                    </svg>
                    <div>
                        <span class="font-semibold">Save this number!</span> You can track your real-time queue position or return to your student dashboard at any time. Records staff will call your number when it's your turn.
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3">
                    <a
                        href="{{ route('tickets.show', ['ticket_number' => $statusParam]) }}"
                        class="flex-1 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-md hover:bg-blue-700 transition text-center"
                    >
                        View Live Status
                    </a>
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex-1 rounded-lg border border-slate-300 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
                    >
                        Return to Dashboard
                    </a>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>