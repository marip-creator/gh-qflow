<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Records Dashboard</h2>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        
        @if(session('success')) <div class="bg-green-100 text-green-800 p-3 rounded shadow-sm">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="bg-red-100 text-red-800 p-3 rounded shadow-sm">{{ session('error') }}</div> @endif

        {{-- Two-Panel Layout for Intake & Release Queues --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- PANEL 1: Intake Queue & Serving --}}
            <div class="space-y-6">
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-slate-800">Intake Queue (Waiting)</h3>
                        <form action="{{ route('records.callIntake') }}" method="POST">
                            @csrf
                            <input type="hidden" name="window_id" value="1">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded shadow transition">
                                Call Next Intake
                            </button>
                        </form>
                    </div>
                    <ul class="space-y-2 max-h-60 overflow-y-auto">
                        @forelse($intakeQueue as $ticket)
                            <li class="border p-3 rounded flex justify-between items-center bg-gray-50">
                                <div>
                                    <span class="font-mono font-bold text-blue-600">{{ $ticket->display_number }}</span> - {{ $ticket->purpose }}
                                    <span class="text-xs text-slate-500 block">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="text-gray-500 italic text-sm">No tickets waiting in intake.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Currently Serving Intake Panel --}}
                <div class="bg-white p-6 rounded-lg shadow border-2 border-blue-500">
                    <h3 class="text-lg font-bold mb-3 text-slate-800">Currently Serving (Intake)</h3>
                    @php $serving = \App\Models\Ticket::where('status', 'at_records_intake')->first(); @endphp
                    @if($serving)
                        <div class="text-3xl font-mono font-extrabold text-blue-600 mb-4">{{ $serving->display_number }}</div>
                        
                        <form action="{{ route('records.forward', $serving) }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="flex items-center gap-3">
                                <label class="text-sm font-medium text-slate-700 whitespace-nowrap">Amount Due (₱):</label>
                                <input type="number" step="0.01" name="amount" placeholder="0.00" class="border p-2 rounded w-full max-w-[150px] text-sm" value="{{ $serving->amount_due }}" required>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
                                    Save Fee & Forward to Accounting
                                </button>
                            </div>
                        </form>
                        
                        <div class="mt-4 pt-3 border-t">
                            <form action="{{ route('records.cancel', $serving) }}" method="POST">
                                @csrf 
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded text-xs font-semibold transition">
                                    Cancel Ticket
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-gray-500 italic text-sm">No ticket currently called at intake window.</p>
                    @endif
                </div>
            </div>

            {{-- PANEL 2: Release Queue & Serving --}}
            <div class="space-y-6">
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-slate-800">Release Queue (Ready for Pickup)</h3>
                        <form action="{{ route('records.callRelease') }}" method="POST">
                            @csrf
                            <input type="hidden" name="window_id" value="1">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded shadow transition">
                                Call Next Release
                            </button>
                        </form>
                    </div>
                    <ul class="space-y-2 max-h-60 overflow-y-auto">
                        @forelse($releaseQueue as $ticket)
                            <li class="border p-3 rounded flex justify-between items-center bg-gray-50">
                                <div>
                                    <span class="font-mono font-bold text-emerald-600">{{ $ticket->display_number }}</span> - {{ $ticket->purpose }}
                                    <span class="text-xs text-slate-500 block">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="text-gray-500 italic text-sm">No tickets waiting for release.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Currently Serving Release Panel --}}
                <div class="bg-white p-6 rounded-lg shadow border-2 border-green-500">
                    <h3 class="text-lg font-bold mb-3 text-slate-800">Currently Serving (Release Window)</h3>
                    @php $servingRelease = \App\Models\Ticket::where('status', 'at_release')->first(); @endphp
                    @if($servingRelease)
                        <div class="text-3xl font-mono font-extrabold text-green-600 mb-4">{{ $servingRelease->display_number }}</div>
                        <p class="text-xs text-slate-600 mb-4">Purpose: <span class="font-semibold">{{ $servingRelease->purpose }}</span></p>
                        
                        <div class="flex gap-2">
                            <form action="{{ route('records.complete', $servingRelease) }}" method="POST">
                                @csrf 
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
                                    Mark as Released & Complete
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-gray-500 italic text-sm">No ticket currently called at release window.</p>
                    @endif
                </div>
            </div>

        </div>

    </div>
</x-app-layout>