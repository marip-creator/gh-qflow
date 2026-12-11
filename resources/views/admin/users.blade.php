
@extends('layouts.admin')

@php($title = 'Manage Users & Staff')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            Manage Users & Staff
        </h1>
        <p class="text-xs text-slate-500">
            Manage staff and beneficiary accounts and their access status.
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

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            <p class="font-semibold mb-1">Please correct the following:</p>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Staff Accounts
            </p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">
                {{ $staffCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Admin, Records, Accounting and Cashier
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                End Users
            </p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">
                {{ $endUserCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Students, Parents, Alumni and Teachers
            </p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200">
        <a
            href="{{ route('admin.users', ['tab' => 'staff']) }}"
            class="px-4 py-3 text-sm font-semibold border-b-2 transition
                {{ $tab === 'staff'
                    ? 'border-blue-600 text-blue-700'
                    : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Staff Accounts
        </a>

        <a
            href="{{ route('admin.users', ['tab' => 'users']) }}"
            class="px-4 py-3 text-sm font-semibold border-b-2 transition
                {{ $tab === 'users'
                    ? 'border-blue-600 text-blue-700'
                    : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            End Users
        </a>
    </div>

    {{-- Account section heading --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">
                {{ $tab === 'staff' ? 'Staff Accounts' : 'End User Accounts' }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                {{ $accounts->total() }} matching accounts
            </p>
        </div>

        @if ($tab === 'staff')
            <button
                id="open-add-staff-modal"
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition"
            >
                + Add Staff
            </button>
        @endif
    </div>

    {{-- Search and filters --}}
    <form method="GET" action="{{ route('admin.users') }}"
        class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">

        <input type="hidden" name="tab" value="{{ $tab }}">

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">

            <div class="md:col-span-2">
                <label for="search"
                    class="block text-xs font-semibold text-slate-600 mb-1">
                    Search
                </label>

                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name or email..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="role"
                    class="block text-xs font-semibold text-slate-600 mb-1">
                    Role
                </label>

                <select
                    id="role"
                    name="role"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                >
                    <option value="">All Roles</option>

                    @if ($tab === 'staff')
                        <option value="admin" @selected($role === 'admin')>Admin</option>
                        <option value="records" @selected($role === 'records')>Records</option>
                        <option value="accounting" @selected($role === 'accounting')>Accounting</option>
                        <option value="cashier" @selected($role === 'cashier')>Cashier</option>
                    @else
                        <option value="student" @selected($role === 'student')>Student</option>
                        <option value="parent" @selected($role === 'parent')>Parent</option>
                        <option value="alumni" @selected($role === 'alumni')>Alumni</option>
                        <option value="teacher" @selected($role === 'teacher')>Teacher</option>
                    @endif
                </select>
            </div>

            <div>
                <label for="status"
                    class="block text-xs font-semibold text-slate-600 mb-1">
                    Account Status
                </label>

                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                >
                    <option value="">All Statuses</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-2 mt-4">
            <a
                href="{{ route('admin.users', ['tab' => $tab]) }}"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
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

    {{-- Accounts table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">

                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Name</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Created</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse ($accounts as $account)
                        @php($isActive = (bool) $account->is_active)

                        <tr class="hover:bg-slate-50/80">

                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $account->name }}

                                @if (auth()->id() === $account->id)
                                    <span class="ml-1 text-xs text-blue-600">(You)</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $account->email }}
                            </td>

                            <td class="px-5 py-3.5 text-slate-700">
                                {{ ucfirst($account->role) }}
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

                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                {{ $account->created_at?->format('M d, Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-3.5 text-right">
                                <form
                                    action="{{ route('admin.users.toggle', $account) }}"
                                    method="POST"
                                    class="inline"
                                    data-confirm-title="{{ $isActive ? 'Deactivate account?' : 'Activate account?' }}"
                                    data-confirm-message="{{ $isActive ? 'This user will no longer be able to access QFlow. Continue?' : 'This account will be able to access QFlow again. Continue?' }}"
                                    data-confirm-label="{{ $isActive ? 'Deactivate Account' : 'Activate Account' }}"
                                    data-confirm-tone="{{ $isActive ? 'danger' : 'primary' }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        @if (auth()->id() === $account->id && $isActive)
                                            disabled
                                        @endif
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition
                                            {{ auth()->id() === $account->id && $isActive
                                                ? 'cursor-not-allowed bg-slate-100 text-slate-400'
                                                : ($isActive
                                                    ? 'bg-red-50 text-red-700 hover:bg-red-100'
                                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100') }}"
                                    >
                                        {{ $isActive ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center">
                                <p class="text-sm font-semibold text-slate-700">
                                    No accounts found.
                                </p>
                                <p class="text-xs text-slate-500 mt-1">
                                    Try changing your search or filters.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($accounts->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>

    {{-- Add Staff Modal --}}
    @if ($tab === 'staff')
        <div
            id="add-staff-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="add-staff-modal-title"
        >
            <div class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">

                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h2 id="add-staff-modal-title"
                        class="text-lg font-bold text-slate-900">
                        Add New Staff
                    </h2>

                    <button
                        id="close-add-staff-modal"
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close modal"
                    >
                        &times;
                    </button>
                </div>

                <form action="{{ route('admin.users.store') }}" method="POST"
                    class="space-y-4">
                    @csrf

                    <div>
                        <label for="staff-name"
                            class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Full Name
                        </label>

                        <input
                            id="staff-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Full Name"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            required
                        >
                    </div>

                    <div>
                        <label for="staff-email"
                            class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Email
                        </label>

                        <input
                            id="staff-email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="Email"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            required
                        >
                    </div>

                    <div>
                        <label for="staff-password"
                            class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Password
                        </label>

                        <input
                            id="staff-password"
                            type="password"
                            name="password"
                            placeholder="At least 8 characters"
                            minlength="8"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            required
                        >
                    </div>

                    <div>
                        <label for="staff-role"
                            class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Role
                        </label>

                        <select
                            id="staff-role"
                            name="role"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                            required
                        >
                            <option value="records" @selected(old('role') === 'records')>
                                Records Staff
                            </option>
                            <option value="accounting" @selected(old('role') === 'accounting')>
                                Accounting Staff
                            </option>
                            <option value="cashier" @selected(old('role') === 'cashier')>
                                Cashier Staff
                            </option>
                            <option value="admin" @selected(old('role') === 'admin')>
                                Admin
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="staff-station"
                            class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Assigned Station (Optional)
                        </label>

                        <select
                            id="staff-station"
                            name="station_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                        >
                            <option value="">No assigned station</option>

                            @foreach ($stations as $station)
                                <option
                                    value="{{ $station->id }}"
                                    @selected(old('station_id') == $station->id)
                                >
                                    {{ $station->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            id="cancel-add-staff-modal"
                            type="button"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
                        >
                            Create Staff Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal JavaScript --}}
    @if ($tab === 'staff')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('add-staff-modal');
                const openBtn = document.getElementById('open-add-staff-modal');
                const closeBtn = document.getElementById('close-add-staff-modal');
                const cancelBtn = document.getElementById('cancel-add-staff-modal');

                const setModalOpen = (open) => {
                    if (!modal) return;

                    modal.classList.toggle('hidden', !open);
                    modal.classList.toggle('flex', open);
                };

                openBtn?.addEventListener('click', () => setModalOpen(true));
                closeBtn?.addEventListener('click', () => setModalOpen(false));
                cancelBtn?.addEventListener('click', () => setModalOpen(false));

                modal?.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        setModalOpen(false);
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        setModalOpen(false);
                    }
                });

                @if ($errors->any())
                    setModalOpen(true);
                @endif
            });
        </script>
    @endif

@endsection