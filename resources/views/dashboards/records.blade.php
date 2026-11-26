<x-app-layout>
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
            <div class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 to-indigo-600 shadow-lg">
                <div class="flex flex-col gap-6 p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-blue-100">
                            QFlow Records Station
                        </p>
                        <h3 class="mt-2 text-2xl font-bold sm:text-3xl">
                            Welcome, {{ Auth::user()->name }}!
                        </h3>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">
                            You are logged in as Records Staff. Use this station to process initial document requests and release completed documents.
                        </p>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- SECTION 1: INTAKE QUEUE                    -->
            <!-- ========================================== -->
            <h2 class="text-xl font-bold text-slate-800 mt-8 mb-4 border-b pb-2">Records Intake</h2>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- 1A. Intake Queue (Waiting) -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-4 mb-6">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Intake Queue</h3>
                                <p class="text-xs text-slate-500 mt-0.5">New requests awaiting initial review</p>
                            </div>

                            <form action="{{ route('records.call.intake') }}" method="POST">
                                @csrf
                                <input type="hidden" name="window_id" value="{{ Auth::user()->window_id ?? 1 }}">
                                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                                    Call Next
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                            @forelse($intakeQueue as $ticket)
                                <li class="border border-slate-100 p-4 rounded-xl flex justify-between items-center bg-slate-50 shadow-sm">
                                    <div>
                                        <span class="font-mono font-bold text-blue-700 text-base">{{ $ticket->display_number }}</span> 
                                        <span class="text-slate-700 font-medium ml-2">- {{ $ticket->purpose }}</span>
                                        <span class="text-xs text-slate-500 block mt-1">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm py-6 text-center border border-dashed border-slate-200 rounded-xl">
                                    No tickets waiting in intake queue.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- 1B. Currently Serving (Intake) -->
                <div class="rounded-2xl border-2 border-blue-500 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving (Intake)</h3>
                        <p class="text-xs text-slate-500 mb-6">Active ticket at records intake</p>

                        @php $servingIntake = \App\Models\Ticket::where('status', 'at_records_intake')->first(); @endphp
                        @if($servingIntake)
                            <div class="mb-6 rounded-xl bg-blue-50 p-4 border border-blue-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Requesting Document</span>
                                    <span class="font-mono text-sm font-bold text-blue-700">{{ $servingIntake->display_number ?? $servingIntake->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $servingIntake->purpose }}</div>
                                <div class="mt-2 space-y-1 text-sm text-slate-700">
                                    <p class="text-xs text-slate-600">Student: <span class="font-medium">{{ $servingIntake->user->name ?? 'N/A' }}</span></p>
                                    @if(!empty($servingIntake->notes))
                                        <p class="text-xs text-slate-500 italic">Notes: "{{ $servingIntake->notes }}"</p>
                                    @endif
                                </div>
                            </div>

                            <form action="{{ route('records.forward.accounting', $servingIntake) }}" method="POST" class="space-y-4">
                                @csrf
                                <div class="flex flex-col gap-2">
                                    <label class="text-sm font-medium text-slate-700">Amount Due (₱):</label>
                                    <input type="number" step="0.01" name="amount_due" placeholder="0.00" value="{{ $servingIntake->amount_due }}" required class="border border-slate-300 rounded-xl p-2.5 text-sm w-full focus:ring-2 focus:ring-blue-600 focus:border-blue-600">
                                </div>

                                                            <!-- UPDATE THIS SECTION -->
                            <div class="flex gap-2">
                                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                                    Save Fee & Forward
                                </button>
                            </div>
                            </form>

                            <div class="mt-3 flex gap-2">
                                <!-- NEW: HOLD BUTTON -->
                                <form action="{{ route('records.hold', $servingIntake) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full rounded-xl bg-amber-100 text-amber-700 py-2 text-sm font-bold shadow-sm transition hover:bg-amber-200">
                                        Put on Hold
                                    </button>
                                </form>

                                <!-- CANCEL BUTTON -->
                                <form action="{{ route('records.cancel', $servingIntake) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Cancel this ticket?')" class="w-full rounded-xl bg-red-100 text-red-700 py-2 text-sm font-bold shadow-sm transition hover:bg-red-200">
                                        Cancel
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center py-12 text-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <p class="text-slate-500 italic text-sm">No one currently at intake window.</p>
                                <p class="text-xs text-slate-400 mt-1">Click "Call Next" from the queue.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- SECTION 2: RELEASE QUEUE                   -->
            <!-- ========================================== -->
            <h2 class="text-xl font-bold text-slate-800 mt-10 mb-4 border-b pb-2">Records Release</h2>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- 2A. Release Queue (Waiting) -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-4 mb-6">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Release Queue</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Paid documents ready for pickup</p>
                            </div>

                            <form action="{{ route('records.call.release') }}" method="POST">
                                @csrf
                                <input type="hidden" name="window_id" value="{{ Auth::user()->window_id ?? 2 }}">
                                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2">
                                    Call Next
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                            @forelse($releaseQueue as $ticket)
                                <li class="border border-slate-100 p-4 rounded-xl flex justify-between items-center bg-slate-50 shadow-sm">
                                    <div>
                                        <span class="font-mono font-bold text-indigo-700 text-base">{{ $ticket->display_number }}</span> 
                                        <span class="text-slate-700 font-medium ml-2">- {{ $ticket->purpose }}</span>
                                        <span class="text-xs text-slate-500 block mt-1">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm py-6 text-center border border-dashed border-slate-200 rounded-xl">
                                    No tickets waiting for release.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- 2B. Currently Serving (Release) -->
                <div class="rounded-2xl border-2 border-indigo-500 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving (Release)</h3>
                        <p class="text-xs text-slate-500 mb-6">Active ticket at release window</p>

                        @php $servingRelease = \App\Models\Ticket::where('status', 'at_release')->first(); @endphp
                            @if($servingRelease)
                            <div class="mb-6 rounded-xl bg-indigo-50 p-4 border border-indigo-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Document for Release</span>
                                    <span class="font-mono text-sm font-bold text-indigo-700">{{ $servingRelease->display_number ?? $servingRelease->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $servingRelease->purpose }}</div>
                                <div class="mt-2 space-y-1 text-sm text-slate-700">
                                    <p class="text-xs text-slate-600">Student: <span class="font-medium">{{ $servingRelease->user->name ?? 'N/A' }}</span></p>
                                </div>
                            </div>

                            <div class="flex gap-2 mt-4">
                                <!-- HOLD BUTTON -->
                                <form action="{{ route('records.hold', $servingRelease) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full rounded-xl bg-amber-100 text-amber-700 py-2.5 text-sm font-bold shadow-sm transition hover:bg-amber-200">
                                        Put on Hold
                                    </button>
                                </form>

                                <!-- COMPLETE BUTTON -->
                                <form action="{{ route('records.complete', $servingRelease) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                                        Mark as Released
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center py-12 text-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <p class="text-slate-500 italic text-sm">No one currently at release window.</p>
                                <p class="text-xs text-slate-400 mt-1">Click "Call Next" from the queue.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- SECTION 3: HELD TICKETS                    -->
            <!-- ========================================== -->
            <h2 class="text-xl font-bold text-slate-800 mt-10 mb-4 border-b pb-2">Held Tickets (No-Show)</h2>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                
                <!-- 3A. Held Intake Tickets -->
                <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-6 shadow-sm">
                    <h3 class="text-md font-bold text-amber-800 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Held Intake
                    </h3>
                    <div class="space-y-3">
                        @forelse($heldIntake as $ticket)
                            <div class="border border-amber-200 bg-white rounded-xl p-4 flex flex-col justify-between">
                                                                <div>
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <span class="font-mono font-bold text-amber-700 text-lg">{{ $ticket->display_number }}</span>
                                            
                                            {{-- ADDED: Carried Over Badge --}}
                                            @if(!$ticket->created_at->isToday())
                                                <span class="ml-1 text-[10px] font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded border border-red-200">
                                                    From {{ $ticket->created_at->format('M d') }}
                                                </span>
                                            @endif
                                            
                                        </div>
                                        <span class="text-xs font-bold text-amber-600 uppercase tracking-wider bg-amber-100 px-2 py-1 rounded">Intake</span>
                                    </div>
                                    <p class="text-sm font-medium text-slate-800 mt-1">{{ $ticket->purpose }}</p>
                                    <p class="text-xs text-slate-600 mt-1">Student: {{ $ticket->user->name ?? 'N/A' }}</p>
                                </div>
                                <div class="mt-4 flex gap-2">
                                    <form action="{{ route('records.recall', $ticket) }}" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg bg-blue-600 text-white py-1.5 text-xs font-bold shadow hover:bg-blue-700">Recall</button>
                                    </form>
                                    <form action="{{ route('records.cancel', $ticket) }}" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Cancel this held ticket?')" class="w-full rounded-lg bg-red-600 text-white py-1.5 text-xs font-bold shadow hover:bg-red-700">Cancel</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-amber-600/70 italic text-sm text-center py-6 border border-dashed border-amber-200 rounded-xl">No intake tickets on hold.</p>
                        @endforelse
                    </div>
                </div>

                <!-- 3B. Held Release Tickets -->
                <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-6 shadow-sm">
                    <h3 class="text-md font-bold text-amber-800 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Held Release
                    </h3>
                    <div class="space-y-3">
                        @forelse($heldRelease as $ticket)
                            <div class="border border-amber-200 bg-white rounded-xl p-4 flex flex-col justify-between">
                                <div>
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <span class="font-mono font-bold text-indigo-700 text-lg">{{ $ticket->display_number }}</span>
                                            
                                            {{-- ADDED: Carried Over Badge --}}
                                            @if(!$ticket->created_at->isToday())
                                                <span class="ml-1 text-[10px] font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded border border-red-200">
                                                    From {{ $ticket->created_at->format('M d') }}
                                                </span>
                                            @endif
                                            
                                        </div>
                                        <span class="text-xs font-bold text-indigo-600 uppercase tracking-wider bg-indigo-100 px-2 py-1 rounded">Release</span>
                                    </div>
                                    <p class="text-sm font-medium text-slate-800 mt-1">{{ $ticket->purpose }}</p>
                                    <p class="text-xs text-slate-600 mt-1">Student: {{ $ticket->user->name ?? 'N/A' }}</p>
                                </div>
                                <div class="mt-4 flex gap-2">
                                    <form action="{{ route('records.recall', $ticket) }}" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg bg-indigo-600 text-white py-1.5 text-xs font-bold shadow hover:bg-indigo-700">Recall for Pickup</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-amber-600/70 italic text-sm text-center py-6 border border-dashed border-amber-200 rounded-xl">No release tickets on hold.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>