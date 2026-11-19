@props([
    'ticketNumber',
    'purpose',
    'userName',
    'roleBadge' => 'Student',
    'windowNumber' => null,
    'amount' => null,
    'badgeColor' => 'bg-blue-100 text-blue-700'
])

<div class="border border-slate-200 bg-white p-4 rounded-xl shadow-sm flex flex-col justify-between gap-3">
    <div class="flex items-start justify-between">
        <div>
            <span class="font-mono font-bold text-lg text-blue-600">{{ $ticketNumber }}</span>
            <p class="text-sm font-semibold text-slate-800 mt-0.5">Purpose: {{ $purpose }}</p>
        </div>
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeColor }}">
            {{ $roleBadge }}
        </span>
    </div>

    <div class="text-xs text-slate-500 space-y-1">
        <p>User: <span class="font-medium text-slate-700">{{ $userName }}</span></p>
        @if($windowNumber)
            <p>Window: <span class="font-medium text-slate-700">Window {{ $windowNumber }}</span></p>
        @endif
        @if($amount !== null)
            <p>Amount Due: <span class="font-bold text-emerald-600">₱{{ number_format($amount, 2) }}</span></p>
        @endif
    </div>

    @if($slot->isNotEmpty())
        <div class="mt-2 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            {{ $slot }}
        </div>
    @endif
</div>