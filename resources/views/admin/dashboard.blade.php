<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Admin Dashboard</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="grid grid-cols-4 gap-4 mb-6 text-center text-white">
            <div class="bg-blue-600 p-4 rounded shadow"><div class="text-3xl font-bold">{{ $totalToday }}</div>Total Today</div>
            <div class="bg-green-600 p-4 rounded shadow"><div class="text-3xl font-bold">{{ $completedToday }}</div>Completed Today</div>
            <div class="bg-amber-500 p-4 rounded shadow"><div class="text-3xl font-bold">{{ $activeNow }}</div>Active Now</div>
            <div class="bg-red-600 p-4 rounded shadow"><div class="text-3xl font-bold">{{ $cancelledToday }}</div>Cancelled</div>
        </div>
        
        <div class="bg-white p-6 rounded shadow">
            <h3 class="font-bold mb-4">Station Load (Waiting)</h3>
            <ul class="space-y-2">
                <li>Records: <strong>{{ $stationLoad['records'] }}</strong></li>
                <li>Accounting: <strong>{{ $stationLoad['accounting'] }}</strong></li>
                <li>Cashier: <strong>{{ $stationLoad['cashier'] }}</strong></li>
                <li>Release: <strong>{{ $stationLoad['release'] }}</strong></li>
            </ul>
        </div>
        
        <div class="mt-6 flex gap-4">
            <a href="{{ route('admin.users') }}" class="bg-gray-800 text-white px-4 py-2 rounded">Manage Staff</a>
            <a href="{{ route('admin.reports') }}" class="bg-gray-800 text-white px-4 py-2 rounded">View Logs & CSV</a>
        </div>
    </div>
</x-app-layout>