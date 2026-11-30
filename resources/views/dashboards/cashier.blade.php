<x-app-layout>
    <div class="min-h-screen bg-slate-50 py-10" x-data="{ paymentMethod: 'cash' }">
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
            <div class="overflow-hidden rounded-2xl bg-gradient-to-r from-violet-700 to-indigo-600 shadow-lg">
                <div class="flex flex-col gap-6 p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-violet-100">
                            QFlow Cashier Station
                        </p>

                        <h3 class="mt-2 text-2xl font-bold sm:text-3xl">
                            Welcome, {{ Auth::user()->name }}!
                        </h3>

                        <p class="mt-3 max-w-2xl text-sm leading-6 text-violet-100 sm:text-base">
                            You are logged in as Cashier Staff. Use this station
                            to assist students with cashier-related transactions
                            and payment inquiries.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Two-Panel Layout for Queue & Active Serving -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                <!-- Payment Queue (Waiting) -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-4 mb-6">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Payment Queue</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Tickets waiting for cashier processing</p>
                            </div>

                            <form action="{{ route('cashier.call') }}" method="POST">
                                @csrf
                                <input type="hidden" name="window_id" value="{{ Auth::user()->window_id ?? 1 }}">
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-bold text-white shadow transition hover:bg-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-600 focus:ring-offset-2"
                                >
                                    Call Next
                                </button>
                            </form>
                        </div>

                        <ul class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                            @forelse($queue as $ticket)
                                <li class="border border-slate-100 p-4 rounded-xl flex justify-between items-center bg-slate-50 shadow-sm">
                                    <div>
                                        <span class="font-mono font-bold text-violet-700 text-base">{{ $ticket->display_number }}</span> 
                                        <span class="text-slate-700 font-medium ml-2">- {{ $ticket->purpose }}</span>
                                        <span class="text-xs text-slate-500 block mt-1">Fee: ₱{{ number_format($ticket->amount_due ?? 0, 2) }} | User: {{ $ticket->user->name ?? 'N/A' }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="text-slate-400 italic text-sm py-6 text-center border border-dashed border-slate-200 rounded-xl">
                                    No tickets waiting in payment queue.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- Currently Serving (Cashier Window) -->
                <div class="rounded-2xl border-2 border-violet-500 bg-white p-6 shadow-sm sm:p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Currently Serving</h3>
                        <p class="text-xs text-slate-500 mb-6">Active ticket at cashier window</p>

                        @php $serving = \App\Models\Ticket::where('status', 'at_cashier')->first(); @endphp
                        @if($serving)
                            <div class="mb-6 rounded-xl bg-violet-50 p-4 border border-violet-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-violet-600">Requesting Document</span>
                                    <span class="font-mono text-sm font-bold text-violet-700">{{ $serving->display_number ?? $serving->ticket_number }}</span>
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $serving->purpose }}</div>
                                <div class="mt-2 space-y-1 text-sm text-slate-700">
                                    <p>Amount Due: <span class="font-bold text-emerald-600 text-base">₱{{ number_format($serving->amount_due ?? 0, 2) }}</span></p>
                                    <p class="text-xs text-slate-600">Student: <span class="font-medium">{{ $serving->user->name ?? 'N/A' }}</span></p>
                                    @if(!empty($serving->notes))
                                        <p class="text-xs text-slate-500 italic">Notes: "{{ $serving->notes }}"</p>
                                    @endif
                                </div>
                            </div>

                            
                            <form action="{{ route('cashier.pay', $serving) }}" method="POST" class="space-y-4">
                                @csrf
                                
                                <div class="flex flex-col gap-2">
                                    <label class="text-sm font-medium text-slate-700">Payment Method:</label>
                                    <select name="payment_method" x-model="paymentMethod" class="border border-slate-300 rounded-xl p-2.5 text-sm w-full focus:ring-2 focus:ring-violet-600 focus:border-violet-600">
                                        <option value="cash">Cash</option>
                                        <option value="online">Online Payment</option>
                                        <option value="waived">Waived</option>
                                    </select>
                                </div>

                                <!-- Reference Number Input for Online Payments -->
                                <div class="flex flex-col gap-2" x-show="paymentMethod === 'online'" x-cloak>
                                    <label class="text-sm font-medium text-slate-700">Reference Number:</label>
                                    <input type="text" name="reference_number" placeholder="Enter online transaction reference no." class="border border-slate-300 rounded-xl p-2.5 text-sm w-full focus:ring-2 focus:ring-violet-600 focus:border-violet-600">
                                </div>

                                <div>
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                                        Mark Paid & Forward to Release
                                    </button>
                                </div>
                            </form>

                            <!-- NEW: HOLD BUTTON -->
                            <div class="mt-3">
                                <form action="{{ route('cashier.hold', $serving) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-amber-100 text-amber-800 px-5 py-2.5 text-sm font-bold shadow-sm transition hover:bg-amber-200">
                                        Put on Hold (No-Show)
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center py-12 text-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                    </svg>
                                </div>
                                <p class="text-slate-500 italic text-sm">No one currently at window.</p>
                                <p class="text-xs text-slate-400 mt-1">Click "Call Next" from the queue to pull a ticket.</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

        </div>

                    <!-- HELD CASHIER TICKETS -->
            @if($heldCashier->count() > 0)
            <h2 class="text-xl font-bold text-slate-800 mt-10 mb-4 border-b pb-2">Held Tickets (No-Show)</h2>
            <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-6 shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($heldCashier as $ticket)
                        <div class="border border-amber-200 bg-white rounded-xl p-4 flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start">
                                    <div>
                                        <span class="font-mono font-bold text-amber-700 text-lg">{{ $ticket->display_number }}</span>
                                        @if(!$ticket->created_at->isToday())
                                            <span class="ml-1 text-[10px] font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded border border-red-200">From {{ $ticket->created_at->format('M d') }}</span>
                                        @endif
                                    </div>
                                    <span class="text-xs font-bold text-amber-600 uppercase tracking-wider bg-amber-100 px-2 py-1 rounded">On Hold</span>
                                </div>
                                <p class="text-sm font-medium text-slate-800 mt-1">{{ $ticket->purpose }}</p>
                                <p class="text-xs text-slate-600 mt-1">Fee: ₱{{ number_format($ticket->amount_due ?? 0, 2) }}</p>
                            </div>
                            <div class="mt-4 flex gap-2">
                                <form action="{{ route('cashier.recall', $ticket) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg bg-violet-600 text-white py-1.5 text-xs font-bold shadow hover:bg-violet-700">Recall</button>
                                </form>
                                <form action="{{ route('cashier.cancel', $ticket) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Return to Accounting?')" class="w-full rounded-lg bg-red-600 text-white py-1.5 text-xs font-bold shadow hover:bg-red-700">Cancel</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

    </div>
</x-app-layout>