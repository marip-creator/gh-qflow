<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Manage Staff</h2></x-slot>
    <div class="py-6 max-w-7xl mx-auto flex gap-6">
        <!-- List -->
        <div class="w-2/3 bg-white p-4 shadow rounded">
            <table class="w-full text-left">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($staff as $s)
                    <tr class="border-b">
                        <td>{{ $s->name }}</td>
                        <td>{{ $s->email }}</td>
                        <td>{{ ucfirst($s->role) }}</td>
                        <td>{{ $s->is_active ? 'Active' : 'Inactive' }}</td>
                        <td>
                            <form action="{{ route('admin.users.toggle', $s) }}" method="POST" class="inline">
                                @csrf <button type="submit" class="text-xs text-blue-600">Toggle Status</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Create -->
        <div class="w-1/3 bg-white p-4 shadow rounded">
            <h3 class="font-bold mb-4">Add New Staff</h3>
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3">
                @csrf
                <input type="text" name="name" placeholder="Full Name" class="w-full border p-2" required>
                <input type="email" name="email" placeholder="Email" class="w-full border p-2" required>
                <input type="password" name="password" placeholder="Password" class="w-full border p-2" required>
                <select name="role" class="w-full border p-2" required>
                    <option value="records">Records Staff</option>
                    <option value="accounting">Accounting Staff</option>
                    <option value="cashier">Cashier Staff</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded">Create User</button>
            </form>
        </div>
    </div>
</x-app-layout>