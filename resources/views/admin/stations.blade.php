@extends('layouts.admin')

@php($title = 'Manage Stations')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Manage Stations</h1>
        <p class="text-xs text-slate-500">Enable or disable queue stations and view their active status.</p>
    </div>
@endsection

@section('content')
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Station</th>
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stations as $station)
                        @php($isActive = (bool) ($station->is_active ?? false))
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $station->name ?? 'Station' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-slate-600">
                                {{ $station->code ?? $station->prefix ?? strtoupper(substr((string) ($station->name ?? 'ST'), 0, 3)) }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($isActive)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <form action="{{ route('admin.stations.toggle', $station) }}" method="POST" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                                    >
                                        {{ $isActive ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">
                                No stations configured.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection