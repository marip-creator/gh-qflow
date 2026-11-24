<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Audit Logs & Reports</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto bg-white p-6 shadow rounded">
        
        <div class="flex justify-between items-center mb-6">
            <form method="GET" action="{{ route('admin.reports') }}" class="flex gap-2">
                <input type="date" name="date" value="{{ request('date') }}" class="border p-2 rounded">
                <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded">Filter</button>
            </form>
            
            <a href="{{ route('admin.reports.csv') }}" class="bg-green-600 text-white px-4 py-2 rounded font-bold">⬇ Download Completed Tickets (CSV)</a>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100">
                <tr><th>Time</th><th>Ticket</th><th>Action</th><th>Staff</th><th>Station</th></tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                <tr class="border-b">
                    <td>{{ $log->created_at->format('M d, H:i') }}</td>
                    <td>{{ $log->ticket?->ticket_number ?? 'N/A' }}</td>
                    <td>{{ str_replace('_', ' ', strtoupper($log->action)) }}</td>
                    <td>{{ $log->staff?->name ?? 'System' }}</td>
                    <td>{{ $log->station?->name ?? 'System' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-app-layout>