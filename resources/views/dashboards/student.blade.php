<x-app-layout>
    <x-slot name="title">{{ ucfirst(Auth::user()->role) }} Dashboard — QFlow</x-slot>
    {{-- Dashboard Header --}}
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ ucfirst(Auth::user()->role) }} Dashboard
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Manage your inquiries and service requests with QFlow.
                </p>
            </div>

            <span class="mt-2 inline-flex w-fit items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 sm:mt-0">
                {{ ucfirst(Auth::user()->role) }} Account
            </span>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-100 py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Welcome Card --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 to-blue-500 p-8 text-white shadow-lg sm:p-10">

                <div class="relative z-10 max-w-2xl">
                    <p class="text-sm font-medium text-blue-100">
                        Welcome to QFlow
                    </p>

                    <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                        Hello, {{ Auth::user()->name }}!
                    </h1>

                    <p class="mt-4 max-w-xl text-sm leading-6 text-blue-50 sm:text-base">
                        Welcome to your {{ Auth::user()->role }} dashboard. You can use QFlow
                        to submit service requests and keep track of your
                        inquiries in one convenient place.
                    </p>

                    {{-- File Ticket Button --}}
                    <a
                        href="{{ route('tickets.create') }}"
                        class="mt-7 inline-flex items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-bold text-blue-700 shadow-md transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-blue-600"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4v16m8-8H4"
                            />
                        </svg>

                        File Ticket
                    </a>
                </div>

                {{-- Decorative Background --}}
                <div class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white opacity-10"></div>
                <div class="pointer-events-none absolute -bottom-20 right-28 h-48 w-48 rounded-full bg-white opacity-10"></div>
            </div>

            {{-- Dashboard Information Cards --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                {{-- Account Information --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-6 w-6"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                        </div>

                        <div>
                            <h3 class="font-semibold text-slate-900">
                                My Account
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                You are signed in as
                                {{ Auth::user()->name }}.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Quick Stats / Summary --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-6 w-6"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 7h6m-6 4h6"
                                />
                            </svg>
                        </div>

                        <div>
                            <h3 class="font-semibold text-slate-900">
                                Ticket Activity
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                You have {{ Auth::user()->tickets->count() }} total ticket(s) recorded in the system.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- "My Tickets" List Section --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
                <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">My Tickets</h3>
                        <p class="text-xs text-slate-500">Review your active and past queue tickets below.</p>
                    </div>
                    <a href="{{ route('tickets.create') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition">
                        + File New Ticket
                    </a>
                </div>

                @php $myTickets = Auth::user()->tickets()->latest()->get(); @endphp

                @if($myTickets->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-sm text-slate-400 italic">You haven't filed any tickets yet.</p>
                        <a href="{{ route('tickets.create') }}" class="mt-3 inline-block rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700 transition">
                            File Your First Ticket
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($myTickets as $ticket)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-5 flex flex-col justify-between gap-4 hover:shadow-md transition">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="font-mono text-lg font-bold text-blue-900">{{ $ticket->display_number }}</span>
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase 
                                            {{ $ticket->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ str_replace('_', ' ', $ticket->status) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 font-medium"><strong class="text-slate-700">Purpose:</strong> {{ $ticket->purpose }}</p>
                                    <p class="text-xs text-slate-500 mt-1">Filed: {{ $ticket->created_at->format('M d, Y • h:i A') }}</p>
                                </div>

                                <div class="pt-3 border-t border-slate-200/60 flex items-center justify-between">
                                    <span class="text-xs text-slate-500">
                                        @if($ticket->amount_due === null)
                                            Fee: Pending assessment
                                        @elseif((float) $ticket->amount_due > 0)
                                            Fee: ₱{{ number_format($ticket->amount_due, 2) }}
                                        @else
                                            No fee required
                                        @endif
                                    </span>
                                    @php
                                        $ticketParam = $ticket->ticket_number ?? $ticket->display_number ?? $ticket->id;
                                    @endphp
                                    <a href="{{ route('tickets.show', ['ticket_number' => $ticketParam]) }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow hover:bg-blue-700 transition">
                                        Track Status &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif
            </div>

        </div>
    </div>

</x-app-layout>