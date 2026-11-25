@extends('layouts.admin')

@php($title = 'Audit Logs & Reports')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Audit Logs &amp; Reports</h1>
        <p class="text-xs text-slate-500">Review station ticket actions and export completed tickets to CSV.</p>
    </div>
@endsection

@section('content')
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ route('admin.reports') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="date"
                    name="date"
                    value="{{ request('date') }}"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                >
                <button
                    type="submit"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    Filter
                </button>
                @if (request('date'))
                    <a
                        href="{{ route('admin.reports') }}"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
                    >
                        Clear
                    </a>
                @endif
            </form>

            <a
                href="{{ route('admin.reports.csv', request()->only('date')) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 transition"
            >
                <span>&darr; Download Completed Tickets (CSV)</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Time</th>
                        <th class="px-4 py-3">Ticket</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Staff</th>
                        <th class="px-4 py-3">Station</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                {{ optional($log->created_at)->format('M d, H:i') ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono font-semibold text-slate-900">
                                {{ $log->ticket?->ticket_number ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-800">
                                {{ str_replace('_', ' ', strtoupper((string) $log->action)) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">
                                {{ $log->staff?->name ?? 'System' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">
                                {{ $log->station?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                No audit logs found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $logs->withQueryString()->links() }}
        </div>
    </div>
@endsection