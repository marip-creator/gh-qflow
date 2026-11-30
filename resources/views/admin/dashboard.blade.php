@extends('layouts.admin')

@php($title = 'Admin Dashboard')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            Admin Dashboard
        </h1>
        <p class="text-xs text-slate-500">
            Daily queue metrics and current station workload overview.
        </p>
    </div>
@endsection

@section('content')

    {{-- Daily statistics --}}
    <div class="grid grid-cols-1 gap-4 text-center text-white sm:grid-cols-2 lg:grid-cols-4">

        <div class="rounded-xl bg-blue-600 p-5 shadow-sm">
            <div class="font-mono text-3xl font-extrabold">
                {{ $totalToday ?? 0 }}
            </div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-blue-100">
                Total Today
            </div>
        </div>

        <div class="rounded-xl bg-emerald-600 p-5 shadow-sm">
            <div class="font-mono text-3xl font-extrabold">
                {{ $completedToday ?? 0 }}
            </div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-emerald-100">
                Completed Today
            </div>
        </div>

        <div class="rounded-xl bg-amber-500 p-5 shadow-sm">
            <div class="font-mono text-3xl font-extrabold">
                {{ $activeNow ?? 0 }}
            </div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-amber-50">
                Active Now
            </div>
        </div>

        <div class="rounded-xl bg-red-600 p-5 shadow-sm">
            <div class="font-mono text-3xl font-extrabold">
                {{ $cancelledToday ?? 0 }}
            </div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-red-100">
                Cancelled Today
            </div>
        </div>

    </div>

    {{-- Station workload --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">
                Station Load
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Current waiting tickets at each physical service counter.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">

                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Station</th>
                        <th class="px-4 py-3 text-right">Waiting Tickets</th>
                        <th class="px-4 py-3 text-right">Release Queue</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">
                            Records
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            {{ $stationLoad['records'] ?? 0 }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            {{ $stationLoad['release'] ?? 0 }}
                        </td>
                    </tr>

                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">
                            Accounting
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            {{ $stationLoad['accounting'] ?? 0 }}
                        </td>
                        <td class="px-4 py-3 text-right text-slate-400">
                            —
                        </td>
                    </tr>

                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">
                            Cashier
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            {{ $stationLoad['cashier'] ?? 0 }}
                        </td>
                        <td class="px-4 py-3 text-right text-slate-400">
                            —
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Release is a processing stage under Records, not a separate physical station.
        </p>

    </div>

    {{-- Pending chatbot questions --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">

            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Unanswered Chatbot Questions
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Questions waiting for administrator review.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">
                    {{ $unansweredCount ?? 0 }} Pending
                </span>
                <a href="{{ route('admin.faqs') }}#ambiguous-questions"
                    class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-800 hover:bg-violet-200">
                    {{ $ambiguousCount ?? 0 }} Ambiguous
                </a>
            </div>

        </div>

        @forelse ($unansweredQuestions as $question)

            <div class="border-b border-slate-100 py-4 last:border-0">

                <div class="mb-2 flex flex-wrap justify-between gap-2">

                    <span class="text-xs font-semibold text-slate-500">
                        Question #{{ $question->id }}
                    </span>

                    <span class="text-xs text-slate-400">
                        {{ $question->created_at?->format('M d, Y h:i A') ?? 'Unknown date' }}
                    </span>

                </div>

                <p class="text-sm font-medium text-slate-800">
                    {{ \Illuminate\Support\Str::limit($question->user_message, 120) }}
                </p>

                <p class="mt-2 text-xs text-slate-500">
                    <span class="font-semibold">Bot response:</span>
                    {{ \Illuminate\Support\Str::limit($question->bot_response, 100) }}
                </p>

            </div>

        @empty

            <div class="rounded-lg bg-slate-50 p-6 text-center">

                <p class="text-sm font-semibold text-slate-700">
                    No pending questions
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    There are currently no chatbot questions awaiting review.
                </p>

            </div>

        @endforelse

        {{-- FAQ management shortcut --}}
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">

            <p class="text-xs text-slate-500">
                Review pending questions and convert useful ones into FAQs.
            </p>

            <a
                href="{{ route('admin.faqs') }}"
                class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
            >
                Manage FAQs
            </a>

        </div>

    </div>

    {{-- Admin shortcuts --}}
    <div class="flex flex-wrap gap-3">

        <a
            href="{{ route('admin.users') }}"
            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
        >
            Manage Staff
        </a>

        <a
            href="{{ route('admin.reports') }}"
            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
        >
            View Logs &amp; CSV
        </a>

    </div>

@endsection