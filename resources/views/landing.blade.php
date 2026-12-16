<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QFlow — Queue Management &amp; Records System</title>
    <link rel="icon" type="image/png" href="{{ asset('images/qflow-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased">

    {{-- ==================== PUBLIC NAVBAR ==================== --}}
    {{-- Mirrors navigation.blade.php but adapts for guests --}}
    <nav class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">

                {{-- Logo + brand --}}
                <a href="{{ route('landing') ?? url('/') }}" class="flex items-center gap-2">
                    <img src="{{ asset('images/qflow-logo.png') }}"
                         alt="QFlow Logo"
                         class="h-9 w-9 object-contain drop-shadow-sm">
                    <span class="text-lg font-bold text-slate-900">QFlow</span>
                </a>

                {{-- Auth actions --}}
                <div class="flex items-center gap-3 sm:gap-4">
                    @auth
                        <a href="{{ route('home') }}"
                           class="text-sm font-medium text-slate-600 hover:text-slate-900">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="text-sm font-medium text-slate-600 hover:text-slate-900">
                            Log in
                        </a>
                        <a href="{{ route('register') }}"
                           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-md hover:bg-blue-700 transition">
                            Register
                        </a>
                    @endauth
                </div>

            </div>
        </div>
    </nav>

    {{-- ==================== HERO ==================== --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-20">
        <div class="flex flex-col items-center text-center">

            <img src="{{ asset('images/qflow-logo.png') }}"
                 alt="QFlow Logo"
                 class="mb-6 block h-20 w-20 sm:h-24 sm:w-24 object-contain drop-shadow-sm">

            <p class="text-xs sm:text-sm font-medium text-slate-600">
                Queue Management &amp; Records System
            </p>

            <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-bold text-slate-900 tracking-tight">
                Smarter queues. Smoother service.
            </h1>

            <p class="mt-4 max-w-2xl text-xs sm:text-sm text-slate-500">
                QFlow is the official queue and records system for school Records, Accounting, and Cashier services.
                File a request, track your transaction, and skip the line — all from your device.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                <a href="{{ route('register') }}"
                   class="rounded-lg bg-blue-600 px-6 py-3 text-center text-sm font-semibold text-white shadow-md hover:bg-blue-700 transition">
                    Create an account
                </a>
                <a href="{{ route('login') }}"
                   class="rounded-lg bg-white border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    Sign in
                </a>
            </div>

        </div>
    </section>

    {{-- ==================== FEATURE CARDS ==================== --}}
    {{-- Same card style as login/register: rounded-2xl, border, shadow-xl --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">

            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl shadow-slate-200/50">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600 mb-4">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">File requests</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    Submit document requests online without waiting at the counter.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl shadow-slate-200/50">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600 mb-4">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Track status</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    See exactly where your transaction is at every station in real time.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl shadow-slate-200/50">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600 mb-4">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Get called by number</h3>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    Wait comfortably — you'll be called when it's your turn at each station.
                </p>
            </div>

        </div>
    </section>

    {{-- ==================== HOW IT WORKS ==================== --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/50">

            <div class="text-center">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
                    How it works
                </h2>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    One ticket. Four stations. Zero confusion.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-2 sm:grid-cols-4 gap-6">
                <div class="text-center">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">1</div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Register</h3>
                    <p class="mt-1 text-xs text-slate-500">Create your account</p>
                </div>
                <div class="text-center">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">2</div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">File</h3>
                    <p class="mt-1 text-xs text-slate-500">Submit a request</p>
                </div>
                <div class="text-center">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">3</div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Track</h3>
                    <p class="mt-1 text-xs text-slate-500">Follow your ticket</p>
                </div>
                <div class="text-center">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">4</div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Claim</h3>
                    <p class="mt-1 text-xs text-slate-500">Pick up your document</p>
                </div>
            </div>

        </div>
    </section>

    {{-- ==================== CTA ==================== --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <div class="rounded-2xl bg-blue-600 p-8 sm:p-12 text-center shadow-xl shadow-blue-200">
            <h2 class="text-xl sm:text-2xl font-bold text-white">
                Ready to skip the line?
            </h2>
            <p class="mt-2 text-xs sm:text-sm text-blue-100">
                Create your account and file your first request in under a minute.
            </p>
            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('register') }}"
                   class="rounded-lg bg-white px-6 py-3 text-sm font-semibold text-blue-600 shadow-md hover:bg-slate-50 transition">
                    Get started
                </a>
                <a href="{{ route('login') }}"
                   class="rounded-lg border border-blue-400 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 transition">
                    I already have an account
                </a>
            </div>
        </div>
    </section>

    {{-- ==================== FOOTER ==================== --}}
    <footer class="border-t border-slate-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-xs text-slate-500">
            <p>© {{ date('Y') }} QFlow — Queue Management &amp; Records System. All rights reserved.</p>
            <p class="mt-2">
                <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 hover:underline">Privacy Notice</a>
            </p>
        </div>
    </footer>

    <x-chatbot-widget />

</body>
</html>