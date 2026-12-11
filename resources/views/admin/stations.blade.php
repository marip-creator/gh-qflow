@extends('layouts.admin')

@php($title = 'Manage Stations')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            Manage Stations
        </h1>
        <p class="text-xs text-slate-500">
            Monitor station workload, assigned staff, and station availability.
        </p>
    </div>
@endsection

@section('content')

    {{-- Feedback messages --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Overall station workload --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Active stations --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Active Stations
            </p>

            <p class="mt-2 text-3xl font-extrabold text-slate-900">
                {{ $stations->where('is_active', true)->count() }}
                /
                {{ $stations->count() }}
            </p>
        </div>

        {{-- Waiting tickets --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Waiting Tickets
            </p>

            <p class="mt-2 text-3xl font-extrabold text-amber-600">
                {{ $stations->sum('waiting_count') }}
            </p>
        </div>

        {{-- Currently serving --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Currently Serving
            </p>

            <p class="mt-2 text-3xl font-extrabold text-blue-600">
                {{ $stations->sum('serving_count') }}
            </p>
        </div>

        {{-- Tickets on hold --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Tickets on Hold
            </p>

            <p class="mt-2 text-3xl font-extrabold text-slate-700">
                {{ $stations->sum('held_count') }}
            </p>
        </div>

    </div>

    {{-- Station details --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-900">
                Station Overview
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Release requests are included under Records because they are handled at the same physical counter.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">

                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Station</th>
                        <th class="px-5 py-3.5">Assigned Staff</th>
                        <th class="px-5 py-3.5">Waiting</th>
                        <th class="px-5 py-3.5">Serving</th>
                        <th class="px-5 py-3.5">On Hold</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse ($stations as $station)

                        <tr class="align-top hover:bg-slate-50/80">

                            {{-- Station name --}}
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">
                                    {{ $station->name }}
                                </p>

                                @if ((int) $station->id === 1)
                                    <p class="mt-1 text-xs text-slate-500">
                                        Includes intake and document release
                                    </p>
                                @endif
                            </td>

                            {{-- Assigned staff --}}
                            <td class="px-5 py-4">
                                @if ($station->users && $station->users->isNotEmpty())

                                    <div class="space-y-2">
                                        @foreach ($station->users as $staff)
                                            <div>
                                                <p class="font-medium text-slate-800">
                                                    {{ $staff->name }}
                                                </p>

                                                <p class="text-xs text-slate-500">
                                                    {{ ucfirst($staff->role) }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>

                                @else
                                    <span class="text-xs text-slate-400">
                                        No active staff assigned
                                    </span>
                                @endif
                            </td>

                            {{-- Waiting --}}
                            <td class="px-5 py-4 font-semibold tabular-nums text-amber-700">
                                {{ $station->waiting_count ?? 0 }}
                            </td>

                            {{-- Serving --}}
                            <td class="px-5 py-4 font-semibold tabular-nums text-blue-700">
                                {{ $station->serving_count ?? 0 }}
                            </td>

                            {{-- On hold --}}
                            <td class="px-5 py-4 font-semibold tabular-nums text-slate-700">
                                {{ $station->held_count ?? 0 }}
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if ($station->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="px-5 py-4 text-right">
                                <form
                                    action="{{ route('admin.stations.toggle', $station) }}"
                                    method="POST"
                                    class="inline"
                                    data-confirm-title="{{ $station->is_active ? 'Deactivate station?' : 'Activate station?' }}"
                                    data-confirm-message="{{ $station->is_active ? 'Staff will not be able to process tickets at this station while it is inactive. Continue?' : 'This station will become available for ticket processing. Continue?' }}"
                                    data-confirm-label="{{ $station->is_active ? 'Deactivate Station' : 'Activate Station' }}"
                                    data-confirm-tone="{{ $station->is_active ? 'danger' : 'primary' }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition
                                            {{ $station->is_active
                                                ? 'bg-red-50 text-red-700 hover:bg-red-100'
                                                : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                                    >
                                        {{ $station->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>

                        </tr>

                        {{-- Release workload under Records --}}
                        @if ((int) $station->id === 1)

                            <tr class="bg-slate-50/70">
                                <td colspan="7" class="px-5 py-3">

                                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-600">

                                        <span class="font-semibold text-slate-700">
                                            Release Queue:
                                        </span>

                                        <span>
                                            Waiting:
                                            <strong class="text-amber-700">
                                                {{ $station->release_waiting_count ?? 0 }}
                                            </strong>
                                        </span>

                                        <span>
                                            Serving:
                                            <strong class="text-blue-700">
                                                {{ $station->release_serving_count ?? 0 }}
                                            </strong>
                                        </span>

                                        <span>
                                            On Hold:
                                            <strong class="text-slate-700">
                                                {{ $station->release_held_count ?? 0 }}
                                            </strong>
                                        </span>

                                    </div>

                                </td>
                            </tr>

                        @endif

                    @empty

                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center">
                                <p class="text-sm font-semibold text-slate-700">
                                    No stations configured.
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Run the database seeder to create the default QFlow stations.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    <p class="text-xs text-slate-500">
        Workload counts are based on current ticket statuses.
        Station activation currently changes the station status only.
        Enforcement of station restrictions in ticket-processing actions
        will be implemented separately.
    </p>

@endsection