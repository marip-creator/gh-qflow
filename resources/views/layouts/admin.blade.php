<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Admin Panel' }} — QFlow</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 font-sans antialiased">
    @php
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'pattern' => 'admin.dashboard',
            ],
            [
                'label' => 'Staff & Users',
                'route' => 'admin.users',
                'pattern' => 'admin.users*',
            ],
            [
                'label' => 'Stations',
                'route' => 'admin.stations',
                'pattern' => 'admin.stations*',
            ],
            [
                'label' => 'FAQ Management',
                'route' => 'admin.faqs',
                'pattern' => 'admin.faqs*',
            ],
            [
                'label' => 'Chatbot Analytics',
                'route' => 'admin.chatbot.analytics',
                'pattern' => 'admin.chatbot.*',
            ],
            [
                'label' => 'Reports & Logs',
                'route' => 'admin.reports',
                'pattern' => 'admin.reports*',
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            id="admin-sidebar-backdrop"
            class="fixed inset-0 z-30 hidden bg-slate-950/60 lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Sidebar --}}
        <aside
            id="admin-sidebar"
            class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full transform bg-slate-900 text-slate-100 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 flex flex-col justify-between shrink-0"
        >
            <div>
                {{-- Brand Header --}}
                <div class="flex items-center justify-between px-6 py-5 border-b border-slate-800">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 font-mono text-base font-black text-white">
                            QF
                        </div>
                        <div>
                            <span class="block text-base font-extrabold tracking-tight text-white">QFlow Admin</span>
                            <span class="block text-[11px] font-medium uppercase tracking-wider text-slate-400">Control Panel</span>
                        </div>
                    </a>

                    <button
                        id="admin-sidebar-close"
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
                        aria-label="Close sidebar"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Navigation Links --}}
                <nav class="px-3 py-4 space-y-1" aria-label="Admin Navigation">
                    @foreach ($navItems as $item)
                        @php
                            $isActive = request()->routeIs($item['pattern']);
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex items-center justify-between rounded-lg px-3.5 py-2.5 text-sm font-semibold transition {{ $isActive ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                            @if ($isActive)
                                <span class="h-2 w-2 rounded-full bg-white"></span>
                            @endif
                        </a>
                    @endforeach

                    <div class="pt-3 mt-3 border-t border-slate-800">
                        <a
                            href="{{ route('display') }}"
                            target="_blank"
                            class="flex items-center justify-between rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-300 hover:bg-slate-800 hover:text-white transition"
                        >
                            <span>Public Display</span>
                            <span class="text-xs text-slate-400">&nearr;</span>
                        </a>
                    </div>
                </nav>
            </div>

            {{-- Logged-In Admin Footer --}}
            <div class="p-4 border-t border-slate-800 bg-slate-950/50">
                <div class="mb-3">
                    <p class="text-sm font-semibold text-white truncate">{{ Auth::user()->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('profile.edit') }}"
                        class="flex-1 rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-center text-xs font-semibold text-slate-200 hover:bg-slate-700 transition"
                    >
                        Profile
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-red-600/90 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-600 transition"
                        >
                            Log Out
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Bar --}}
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3.5 sm:px-8 shadow-sm">
                <div class="flex items-center gap-3">
                    <button
                        id="admin-sidebar-open"
                        type="button"
                        class="rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        aria-label="Open sidebar"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div>
                        @hasSection('header')
                            @yield('header')
                        @elseif (isset($header))
                            {{ $header }}
                        @else
                            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                                {{ $title ?? 'Admin Dashboard' }}
                            </h1>
                        @endif
                    </div>
                </div>

                <span class="inline-flex items-center rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">
                    Admin
                </span>
            </header>

            {{-- Flash Messages & Page Body --}}
            <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
                @if (session('status'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p class="font-semibold mb-1">Please fix the following errors:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
                {{ $slot ?? '' }}
            </main>
        </div>
    </div>

    <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500">
        <span>© {{ date('Y') }} QFlow</span>
        <span class="mx-2">•</span>
        <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 hover:underline">Privacy Notice</a>
    </footer>

    @include('components.confirmation-modal')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('admin-sidebar-backdrop');
            const openBtn = document.getElementById('admin-sidebar-open');
            const closeBtn = document.getElementById('admin-sidebar-close');

            const setOpen = (open) => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
            };

            openBtn?.addEventListener('click', () => setOpen(true));
            closeBtn?.addEventListener('click', () => setOpen(false));
            backdrop?.addEventListener('click', () => setOpen(false));
        });
    </script>
</body>
</html>