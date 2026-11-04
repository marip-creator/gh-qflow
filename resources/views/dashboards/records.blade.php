<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Records Dashboard</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        
        @if(session('success')) <div class="bg-green-100 text-green-800 p-3 rounded">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="bg-red-100 text-red-800 p-3 rounded">{{ session('error') }}</div> @endif

        <!-- Intake Queue -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Intake Queue (Waiting)</h3>
                <form action="{{ route('records.callIntake') }}" method="POST">
                    @csrf
                    <input type="hidden" name="window_id" value="1">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Call Next Intake</button>
                </form>
            </div>
            <ul class="space-y-2">
                @forelse($intakeQueue as $ticket)
                    <li class="border p-3 rounded flex justify-between items-center bg-gray-50">
                        <div>
                            <span class="font-mono font-bold">{{ $ticket->display_number }}</span> - {{ $ticket->purpose }}
                            (User: {{ $ticket->user->name }})
                        </div>
                    </li>
                @empty
                    <li class="text-gray-500 italic">No tickets waiting.</li>
                @endforelse
            </ul>
        </div>

        <!-- Currently Serving -->
        <div class="bg-white p-6 rounded-lg shadow border-2 border-blue-500">
        <h3 class="text-lg font-bold mb-4">Currently Serving (Intake)</h3>
        @php $serving = \App\Models\Ticket::where('status', 'at_records_intake')->first(); @endphp
        @if($serving)
            <div class="text-2xl font-mono mb-4">{{ $serving->display_number }}</div>
            
            <form action="{{ route('records.forward', $serving) }}" method="POST" class="flex flex-col gap-4">
                @csrf
                
                <div class="flex items-center gap-2">
                    <label class="text-sm font-medium text-slate-700">Amount Due (₱):</label>
                    <input type="number" name="amount" placeholder="0.00" class="border p-2 rounded w-32" value="{{ $serving->amount_due }}" required>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        Save Fee & Forward to Accounting
                    </button>
                </div>
            </form>
            
            <div class="mt-4 pt-4 border-t">
                <form action="{{ route('records.cancel', $serving) }}" method="POST">
                    @csrf <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded text-sm">Cancel Ticket</button>
                </form>
            </div>
        @else
            <p class="text-gray-500 italic">No one currently at window.</p>
        @endif
    </div>

        <!-- Release Queue -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Release Queue (Ready for Pickup)</h3>
                <form action="{{ route('records.callRelease') }}" method="POST">
                    @csrf
                    <input type="hidden" name="window_id" value="1">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Call Next Release</button>
                </form>
            </div>
            <ul class="space-y-2">
                @forelse($releaseQueue as $ticket)
                    <li class="border p-3 rounded flex justify-between items-center bg-gray-50">
                        <span class="font-mono font-bold">{{ $ticket->display_number }}</span>
                    </li>
                @empty
                    <li class="text-gray-500 italic">No tickets waiting for release.</li>
                @endforelse
            </ul>
        </div>

        <!-- Currently Serving Release -->
        @php $servingRelease = \App\Models\Ticket::where('status', 'at_release')->first(); @endphp
        @if($servingRelease)
        <div class="bg-white p-6 rounded-lg shadow border-2 border-green-500">
            <h3 class="text-lg font-bold mb-4">Currently Serving (Release)</h3>
            <div class="text-2xl font-mono mb-4">{{ $servingRelease->display_number }}</div>
            <form action="{{ route('records.complete', $servingRelease) }}" method="POST">
                @csrf <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Mark as Released & Complete</button>
            </form>
        </div>
        @endif

    </div>
</x-app-layout>