<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Records Dashboard</h2>
    </x-slot>

    @php
        $intakeList = $intakeQueue ?? \App\Models\Ticket::where('status', 'waiting_records_intake')->orderBy('created_at')->get();
        $releaseList = $releaseQueue ?? \App\Models\Ticket::where('status', 'waiting_release')->orderBy('updated_at')->get();
        $servingIntake = \App\Models\Ticket::whereIn('status', ['at_records_intake', 'serving_records_intake'])->first();
        $servingRelease = \App\Models\Ticket::whereIn('status', ['at_release', 'serving_release'])->first();
        $defaultIntakeWindow = old('window_id', Auth::user()->window_id ?? 1);
        $defaultReleaseWindow = old('window_id', Auth::user()->window_id ?? 1);
    @endphp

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
                            You are logged in as Records Staff. Process initial document intake requests and release completed documents.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Two-Panel Layout for Intake & Release Queues -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                <!-- 1. INTAKE PANEL -->
                <div class="space-y-6">
                    <!-- Intake Queue List -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Intake Queue (Waiting)</h3>
                                <p class="text-xs text-slate-500">New requests awaiting initial records review</p>
                            </div>
                            <form action="{{ route('records.call.intake') }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <select name="window_id" aria-label="Intake Window" class="border-slate-300 rounded-xl text-sm text-slate-700 focus:border-blue-600 focus:ring-blue-600">
                                    @for($i = 1; $i <= 10; $i++)
                                        <option value="{{ $i }}" @selected((int) $defaultIntakeWindow === $i)>Window {{ $i }}</option>
                                    @endfor
                                </select>
                                <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow transition hover:bg-blue-700">
                                    Call Next Intake
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            @forelse($intakeList as $ticket)
                                <li class="border border-slate-100 p-3 rounded-xl flex justify-between items-center bg-slate-50">
                                    <div>
                                        <span class="font-mono font-bold text-blue-600">{{ $ticket->display_number ?? $ticket->ticket_number }}</span> - {{ $ticket->purpose }}
                                        <span class="text-xs text-slate-500 block mt-0.5">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm text-center py-4">No tickets in intake queue.</li>
                            @endforelse
                        </ul>
                    </div>

                    <!-- Currently Serving Intake -->
                    <div class="rounded-2xl border-2 border-blue-500 bg-white p-6 shadow-sm sm:p-8">
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving (Intake)</h3>
                        <p class="text-xs text-slate-500 mb-4">Active intake window ticket</p>

                        @if($servingIntake)
                            <div class="mb-4 rounded-xl bg-blue-50 p-4 border border-blue-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Requesting Document</span>
                                    <span class="font-mono text-sm font-bold text-blue-700">{{ $servingIntake->display_number ?? $servingIntake->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $servingIntake->purpose }}</div>
                                <p class="text-xs text-slate-600 mt-1">Student: <span class="font-medium">{{ $servingIntake->user->name ?? 'N/A' }}</span></p>
                                @if(!empty($servingIntake->notes))
                                    <p class="text-xs text-slate-500 mt-1 italic">Notes: "{{ $servingIntake->notes }}"</p>
                                @endif
                            </div>

                            <form action="{{ route('records.forward.accounting', $servingIntake) }}" method="POST" class="space-y-4">
                                @csrf
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-sm font-medium text-slate-700">Amount Due (₱):</label>
                                    <input type="number" step="0.01" name="amount_due" placeholder="0.00" value="{{ $servingIntake->amount_due }}" required class="border border-slate-300 rounded-xl p-2.5 text-sm">
                                </div>

                                <div class="flex gap-3">
                                    <button type="submit" class="flex-1 rounded-xl bg-emerald-600 py-2.5 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                                        Save Fee & Forward to Accounting
                                    </button>
                                </div>
                            </form>

                            <form action="{{ route('records.cancel', $servingIntake) }}" method="POST" class="mt-2">
                                @csrf
                                <button type="submit" onclick="return confirm('Are you sure you want to cancel this ticket?')" class="w-full rounded-xl bg-red-100 text-red-700 py-2 text-sm font-bold transition hover:bg-red-200">
                                    Cancel Ticket
                                </button>
                            </form>
                        @else
                            <p class="text-slate-400 italic text-sm text-center py-8">No ticket currently at intake window.</p>
                        @endif
                    </div>
                </div>

                <!-- 2. RELEASE PANEL -->
                <div class="space-y-6">
                    <!-- Release Queue List -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Release Queue (Ready for Pickup)</h3>
                                <p class="text-xs text-slate-500">Paid documents ready for final release</p>
                            </div>
                            <form action="{{ route('records.call.release') }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <select name="window_id" aria-label="Release Window" class="border-slate-300 rounded-xl text-sm text-slate-700 focus:border-indigo-600 focus:ring-indigo-600">
                                    @for($i = 1; $i <= 10; $i++)
                                        <option value="{{ $i }}" @selected((int) $defaultReleaseWindow === $i)>Window {{ $i }}</option>
                                    @endfor
                                </select>
                                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow transition hover:bg-indigo-700">
                                    Call Next Release
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            @forelse($releaseList as $ticket)
                                <li class="border border-slate-100 p-3 rounded-xl flex justify-between items-center bg-slate-50">
                                    <div>
                                        <span class="font-mono font-bold text-indigo-600">{{ $ticket->display_number ?? $ticket->ticket_number }}</span> - {{ $ticket->purpose }}
                                        <span class="text-xs text-slate-500 block mt-0.5">User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm text-center py-4">No tickets waiting for release.</li>
                            @endforelse
                        </ul>
                    </div>

                    <!-- Currently Serving Release -->
                    <div class="rounded-2xl border-2 border-indigo-500 bg-white p-6 shadow-sm sm:p-8">
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving (Release Window)</h3>
                        <p class="text-xs text-slate-500 mb-4">Active release window ticket</p>

                        @if($servingRelease)
                            <div class="mb-4 rounded-xl bg-indigo-50 p-4 border border-indigo-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Document for Release</span>
                                    <span class="font-mono text-sm font-bold text-indigo-700">{{ $servingRelease->display_number ?? $servingRelease->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $servingRelease->purpose }}</div>
                                <p class="text-xs text-slate-600 mt-1">Student: <span class="font-medium">{{ $servingRelease->user->name ?? 'N/A' }}</span></p>
                            </div>

                            <form action="{{ route('records.complete', $servingRelease) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full rounded-xl bg-emerald-600 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700">
                                    Mark as Released & Complete
                                </button>
                            </form>
                        @else
                            <p class="text-slate-400 italic text-sm text-center py-8">No ticket currently at release window.</p>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>