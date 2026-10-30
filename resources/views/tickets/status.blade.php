<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Ticket {{ $ticket->ticket_number }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <p>Status: <strong>{{ $ticket->status }}</strong></p>
                <p>Purpose: {{ $ticket->purpose }}</p>
                <p>Queue position: {{ $queuePosition }}</p>
                <p>Estimated wait: {{ $estimatedWait }} min</p>
            </div>
        </div>
    </div>
</x-app-layout>