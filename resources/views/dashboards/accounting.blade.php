<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Accounting Dashboard</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        
        @if(session('success')) <div class="bg-green-100 text-green-800 p-3 rounded shadow-sm">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="bg-red-100 text-red-800 p-3 rounded shadow-sm">{{ session('error') }}</div> @endif

        <!-- Accounting Queue -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-slate-800">Accounting Queue (Waiting)</h3>
                <form action="{{ route('accounting.call') }}" method="POST">
                    @csrf 
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded shadow transition">Call Next</button>
                </form>
            </div>
            <ul class="space-y-2 max-h-60 overflow-y-auto">
                @forelse($queue as $ticket)
                    <li class="border p-3 rounded flex justify-between items-center bg-gray-50">
                        <div>
                            <span class="font-mono font-bold text-blue-600">{{ $ticket->display_number }}</span> - {{ $ticket->purpose }} 
                            <span class="text-xs text-slate-500 block">Fee: ₱{{ number_format($ticket->amount_due ?? 0, 2) }}</span>
                        </div>
                    </li>
                @empty
                    <li class="text-gray-500 italic text-sm">No tickets waiting in accounting.</li>
                @endforelse
            </ul>
        </div>

        <!-- Currently Serving -->
        <div class="bg-white p-6 rounded-lg shadow border-2 border-blue-500">
            <h3 class="text-lg font-bold mb-3 text-slate-800">Currently Serving</h3>
            @php $serving = \App\Models\Ticket::where('status', 'at_accounting')->first(); @endphp
            @if($serving)
                <div class="text-3xl font-mono font-extrabold text-blue-600 mb-2">{{ $serving->display_number }}</div>
                <p class="text-xs text-slate-600 mb-4">Purpose: <span class="font-semibold">{{ $serving->purpose }}</span> | Fee: <span class="font-semibold text-slate-900">₱{{ number_format($serving->amount_due ?? 0, 2) }}</span></p>
                
                <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-slate-100">
                    {{-- Sign & Forward to Cashier --}}
                    <form action="{{ route('accounting.forward', $serving) }}" method="POST">
                        @csrf 
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
                            Sign & Forward to Cashier
                        </button>
                    </form>

                    {{-- Return to Records --}}
                    <form action="{{ route('accounting.return', $serving) }}" method="POST" onsubmit="return confirm('Return this ticket back to Records?');">
                        @csrf 
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
                            Return to Records
                        </button>
                    </form>
                </div>
            @else
                <p class="text-gray-500 italic text-sm">No one currently at window.</p>
            @endif
    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <!-- Flash Messages -->
            @if(session('success')) 
                <div class="bg-green-100 text-green-800 p-4 rounded-xl shadow-sm border border-green-200">
                    {{ session('success') }}
                </div> 
            @endif
            @if(session('error')) 
                <div class="bg-red-100 text-red-800 p-4 rounded-xl shadow-sm border border-red-200">
                    {{ session('error') }}
                </div> 
            @endif

            <!-- Welcome Card -->
            <div class="overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-700 to-teal-600 shadow-lg">
                <div class="flex flex-col gap-6 p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-emerald-100">
                            QFlow Accounting Station
                        </p>

                        <h3 class="mt-2 text-2xl font-bold sm:text-3xl">
                            Welcome, {{ Auth::user()->name }}!
                        </h3>

                        <p class="mt-3 max-w-2xl text-sm leading-6 text-emerald-100 sm:text-base">
                            You are logged in as Accounting Staff. Use this
                            station to assist students with payment-related
                            transactions and inquiries.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Two-Panel Layout for Queue & Active Serving -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                <!-- 1. Accounting Queue (Waiting) -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-4 mb-6">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Pending Payments Queue</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Tickets waiting for accounting verification</p>
                            </div>

                            <form action="{{ route('accounting.call') }}" method="POST">
                                @csrf
                                <input type="hidden" name="window_id" value="{{ Auth::user()->window_id ?? 1 }}">
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2"
                                >
                                    Call Next
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                            @forelse($queue ?? [] as $ticket)
                                <li class="border border-slate-100 p-4 rounded-xl flex justify-between items-center bg-slate-50 shadow-sm">
                                    <div>
                                        <span class="font-mono font-bold text-emerald-700 text-base">{{ $ticket->display_number }}</span> 
                                        <span class="text-slate-700 font-medium ml-2">- {{ $ticket->purpose }}</span>
                                        <span class="text-xs text-slate-500 block mt-1">Fee: ₱{{ number_format($ticket->amount_due ?? 0, 2) }} | User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm py-6 text-center border border-dashed border-slate-200 rounded-xl">
                                    No tickets waiting in accounting queue.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- 2. Currently Serving Accounting Window -->
                <div class="rounded-2xl border-2 border-emerald-500 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving</h3>
                        <p class="text-xs text-slate-500 mb-6">Active ticket at accounting window</p>

                        @php $serving = \App\Models\Ticket::where('status', 'at_accounting')->first(); @endphp
                        @if($serving)
                            <div class="mb-6 rounded-xl bg-emerald-50 p-4 border border-emerald-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Requesting Document</span>
                                    <span class="font-mono text-sm font-bold text-emerald-700">{{ $serving->display_number ?? $serving->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $serving->purpose }}</div>
                                <div class="mt-2 space-y-1 text-sm text-slate-700">
                                    <p>Fee Due: <span class="font-bold text-emerald-600 text-base">₱{{ number_format($serving->amount_due ?? 0, 2) }}</span></p>
                                    <p class="text-xs text-slate-600">Student: <span class="font-medium">{{ $serving->user->name ?? 'N/A' }}</span></p>
                                @if(!empty($serving->notes))
                                    <p class="text-xs text-slate-500 italic">Notes: "{{ $serving->notes }}"</p>
                                @endif
                            </div>
                        </div>
                            
                            <div class="space-y-3">
                                <!-- Sign & Forward to Cashier -->
                                <form action="{{ route('accounting.forward.cashier', $serving) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                                        Sign & Forward to Cashier
                                    </button>
                                </form>

                                <!-- Return to Records -->
                                <form action="{{ route('accounting.return.records', $serving) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Return this ticket back to records intake?')" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-amber-100 text-amber-800 px-5 py-2.5 text-sm font-bold shadow-sm transition hover:bg-amber-200">
                                        Return to Records
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center py-12 text-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <p class="text-slate-500 italic text-sm">No one currently at accounting window.</p>
                                <p class="text-xs text-slate-400 mt-1">Click "Call Next" from the queue to pull a ticket.</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>