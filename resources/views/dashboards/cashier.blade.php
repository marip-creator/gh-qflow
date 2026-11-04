<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Cashier Dashboard</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        
        @if(session('success')) <div class="bg-green-100 text-green-800 p-3 rounded">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="bg-red-100 text-red-800 p-3 rounded">{{ session('error') }}</div> @endif

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Cashier Queue</h3>
                <form action="{{ route('cashier.call') }}" method="POST">
                    @csrf <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Call Next</button>
                </form>
            </div>
            <ul class="space-y-2">
                @foreach($queue as $ticket)
                    <li class="border p-3 rounded bg-gray-50">
                        <span class="font-mono font-bold">{{ $ticket->display_number }}</span> - ₱{{ $ticket->amount_due ?? 0 }}
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border-2 border-blue-500">
            <h3 class="text-lg font-bold mb-4">Currently Serving</h3>
            @php $serving = \App\Models\Ticket::where('status', 'at_cashier')->first(); @endphp
            @if($serving)
                <div class="text-2xl font-mono mb-4">{{ $serving->display_number }} (Total: ₱{{ $serving->amount_due }})</div>
                
                <div class="flex gap-4 flex-wrap">
                    <form action="{{ route('cashier.cash', $serving) }}" method="POST">
                        @csrf <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Paid (Cash)</button>
                    </form>
                    
                    <form action="{{ route('cashier.online', $serving) }}" method="POST" class="flex gap-2 items-center bg-gray-100 p-2 rounded">
                        @csrf 
                        <input type="text" name="reference" placeholder="Ref #" required class="border p-1 rounded text-sm">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Paid (Online)</button>
                    </form>

                    @if($serving->user->role === 'teacher')
                    <form action="{{ route('cashier.waived', $serving) }}" method="POST">
                        @csrf <button type="submit" class="bg-amber-600 text-white px-4 py-2 rounded">Waived (Teacher)</button>
                    </form>
                    @endif
                </div>
            @else
                <p class="text-gray-500 italic">No one currently at window.</p>
            @endif
        </div>
    </div>
</x-app-layout>