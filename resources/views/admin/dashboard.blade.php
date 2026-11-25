@extends('layouts.admin')

@php($title = 'Admin Dashboard')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Admin Dashboard</h1>
        <p class="text-xs text-slate-500">Daily queue metrics and live station workload overview.</p>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-center text-white">
        <div class="rounded-xl bg-blue-600 p-5 shadow-sm">
            <div class="text-3xl font-extrabold font-mono">{{ $totalToday ?? 0 }}</div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-blue-100">Total Today</div>
        </div>

        <div class="rounded-xl bg-emerald-600 p-5 shadow-sm">
            <div class="text-3xl font-extrabold font-mono">{{ $completedToday ?? 0 }}</div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-emerald-100">Completed Today</div>
        </div>

        <div class="rounded-xl bg-amber-500 p-5 shadow-sm">
            <div class="text-3xl font-extrabold font-mono">{{ $activeNow ?? 0 }}</div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-amber-50">Active Now</div>
        </div>

        <div class="rounded-xl bg-red-600 p-5 shadow-sm">
            <div class="text-3xl font-extrabold font-mono">{{ $cancelledToday ?? 0 }}</div>
            <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-red-100">Cancelled</div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Station Load (Waiting)</h2>
            <span class="text-xs text-slate-500">Current queued count per station</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Station</th>
                        <th class="px-4 py-3 text-right">Waiting Tickets</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">Records</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ $stationLoad['records'] ?? 0 }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">Accounting</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ $stationLoad['accounting'] ?? 0 }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">Cashier</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ $stationLoad['cashier'] ?? 0 }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-semibold text-slate-800">Release</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ $stationLoad['release'] ?? 0 }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <a
            href="{{ route('admin.users') }}"
            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition"
        >
            Manage Staff
        </a>
        <a
            href="{{ route('admin.reports') }}"
            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
        >
            View Logs &amp; CSV
        </a>
    </div>
@endsection