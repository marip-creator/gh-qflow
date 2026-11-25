@extends('layouts.admin')

@php($title = 'Manage Staff')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Manage Staff</h1>
        <p class="text-xs text-slate-500">Create staff accounts and manage active or deactivated status.</p>
    </div>
@endsection

@section('content')
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-slate-600">
            Total Staff Accounts: <span class="font-bold text-slate-900">{{ ($staff ?? collect())->count() }}</span>
        </p>

        <button
            id="open-add-staff-modal"
            type="button"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition"
        >
            <span>+ Add Staff</span>
        </button>
    </div>

    {{-- Staff Accounts Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Name</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($staff as $s)
                        @php($isActive = (bool) ($s->is_active ?? false))
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $s->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $s->email }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ ucfirst((string) $s->role) }}</td>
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
                                <form action="{{ route('admin.users.toggle', $s) }}" method="POST" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        @if (auth()->id() === $s->id) disabled @endif
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ auth()->id() === $s->id ? 'cursor-not-allowed bg-slate-100 text-slate-400' : ($isActive ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100') }}"
                                    >
                                        {{ $isActive ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                No staff accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add Staff Modal --}}
    <div
        id="add-staff-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="add-staff-modal-title"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <h2 id="add-staff-modal-title" class="text-lg font-bold text-slate-900">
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

            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="staff-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Full Name
                    </label>
                    <input
                        id="staff-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Full Name"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        required
                    >
                </div>

                <div>
                    <label for="staff-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Email
                    </label>
                    <input
                        id="staff-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Email"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        required
                    >
                </div>

                <div>
                    <label for="staff-password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Password
                    </label>
                    <input
                        id="staff-password"
                        type="password"
                        name="password"
                        placeholder="Password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        required
                    >
                </div>

                <div>
                    <label for="staff-role" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Role
                    </label>
                    <select
                        id="staff-role"
                        name="role"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        required
                    >
                        <option value="records" @selected(old('role') === 'records')>Records Staff</option>
                        <option value="accounting" @selected(old('role') === 'accounting')>Accounting Staff</option>
                        <option value="cashier" @selected(old('role') === 'cashier')>Cashier Staff</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        id="cancel-add-staff-modal"
                        type="button"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition"
                    >
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>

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

            modal?.addEventListener('click', (e) => {
                if (e.target === modal) setModalOpen(false);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setModalOpen(false);
            });

            @if ($errors->any())
                setModalOpen(true);
            @endif
        });
    </script>
@endsection