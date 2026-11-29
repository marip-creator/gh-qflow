@extends('layouts.admin')

@php($title = 'Audit Logs & Reports')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            Audit Logs &amp; Reports
        </h1>
        <p class="text-xs text-slate-500">
            Monitor ticket activity, review staff actions, and export filtered audit records.
        </p>
    </div>
@endsection

@section('content')

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Matching Log Entries
            </p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">
                {{ $totalLogs }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Unique Tickets
            </p>
            <p class="mt-2 text-3xl font-extrabold text-blue-600">
                {{ $uniqueTickets }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Completed Actions
            </p>
            <p class="mt-2 text-3xl font-extrabold text-emerald-600">
                {{ $completedActions }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Cancelled Actions
            </p>
            <p class="mt-2 text-3xl font-extrabold text-red-600">
                {{ $cancelledActions }}
            </p>
        </div>

    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <div class="mb-4">
            <h2 class="font-bold text-slate-900">
                Filter Audit Logs
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Narrow the results by date, station, staff member, action, or ticket number.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                <p class="mb-1 font-semibold">Please correct the following:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.reports') }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                {{-- Start date --}}
                <div>
                    <label for="date_from" class="mb-1 block text-xs font-semibold text-slate-600">
                        Date From
                    </label>
                    <input
                        id="date_from"
                        type="date"
                        name="date_from"
                        value="{{ $filters['date_from'] ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>

                {{-- End date --}}
                <div>
                    <label for="date_to" class="mb-1 block text-xs font-semibold text-slate-600">
                        Date To
                    </label>
                    <input
                        id="date_to"
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>

                {{-- Station --}}
                <div>
                    <label for="station_id" class="mb-1 block text-xs font-semibold text-slate-600">
                        Station
                    </label>
                    <select
                        id="station_id"
                        name="station_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    >
                        <option value="">All Stations</option>
                        @foreach ($stations as $station)
                            <option
                                value="{{ $station->id }}"
                                @selected(($filters['station_id'] ?? '') == $station->id)
                            >
                                {{ $station->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Staff --}}
                <div>
                    <label for="staff_id" class="mb-1 block text-xs font-semibold text-slate-600">
                        Staff Member
                    </label>
                    <select
                        id="staff_id"
                        name="staff_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    >
                        <option value="">All Staff</option>
                        @foreach ($staffMembers as $staff)
                            <option
                                value="{{ $staff->id }}"
                                @selected(($filters['staff_id'] ?? '') == $staff->id)
                            >
                                {{ $staff->name }} ({{ ucfirst($staff->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Action --}}
                <div>
                    <label for="action" class="mb-1 block text-xs font-semibold text-slate-600">
                        Action
                    </label>
                    <select
                        id="action"
                        name="action"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    >
                        <option value="">All Actions</option>
                        @foreach ($actions as $action)
                            <option
                                value="{{ $action }}"
                                @selected(($filters['action'] ?? '') === $action)
                            >
                                {{ ucwords(str_replace('_', ' ', $action)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Ticket number --}}
                <div>
                    <label for="ticket_number" class="mb-1 block text-xs font-semibold text-slate-600">
                        Ticket Number
                    </label>
                    <input
                        id="ticket_number"
                        type="text"
                        name="ticket_number"
                        value="{{ $filters['ticket_number'] ?? '' }}"
                        placeholder="Search ticket number..."
                        maxlength="100"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>

            </div>

            <div class="mt-5 flex flex-wrap justify-end gap-2">

                <a
                    href="{{ route('admin.reports') }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Clear Filters
                </a>

                <button
                    type="submit"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    Apply Filters
                </button>

            </div>

        </form>
    </div>

    {{-- Audit log table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">

            <div>
                <h2 class="font-bold text-slate-900">
                    Audit Log History
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $logs->total() }} matching entries
                </p>
            </div>

            <a
                href="{{ route('admin.reports.csv', request()->query()) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
            >
                Download Filtered CSV
            </a>

        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">

                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Date &amp; Time</th>
                        <th class="px-4 py-3">Ticket</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Staff</th>
                        <th class="px-4 py-3">Station</th>
                        <th class="px-4 py-3">Notes</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse ($logs as $log)

                        <tr class="align-top hover:bg-slate-50/80">

                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $log->created_at?->format('M d, Y h:i A') ?? 'N/A' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-slate-900">
                                {{ $log->ticket?->ticket_number ?? 'N/A' }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">
                                    {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                {{ $log->staff?->name ?? 'System / Requester' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                {{ $log->station?->name ?? 'System / Unassigned' }}
                            </td>

                            <td class="max-w-xs px-4 py-3 text-xs text-slate-600">
                                {{ \Illuminate\Support\Str::limit($log->notes ?? '—', 100) }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <p class="text-sm font-semibold text-slate-700">
                                    No audit logs found.
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Try changing or clearing your filters.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $logs->links() }}
            </div>
        @endif

    </div>

@endsection