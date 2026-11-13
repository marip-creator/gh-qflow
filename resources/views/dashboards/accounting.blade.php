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
        </div>
    </div>
</x-app-layout>