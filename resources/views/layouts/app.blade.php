<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'QFlow') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('images/qflow-logo.png') }}">

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet"
    />

    {{-- Scripts and Styles --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased text-slate-800">
    <div class="min-h-screen bg-slate-100">

        {{-- Navigation Bar --}}
        <nav class="border-b border-slate-200 bg-white shadow-sm">
            <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">

                {{-- QFlow Logo and Brand --}}
                <a href="{{ route('home') }}"
                   class="flex items-center gap-3">

                    <img
                        src="{{ asset('images/qflow-logo.png') }}"
                        alt="QFlow Logo"
                        class="h-11 w-11 object-contain"
                    >

                    <div>
                        <span class="block text-xl font-bold tracking-tight text-slate-900">
                            QFlow
                        </span>

                        <span class="hidden text-xs text-slate-500 sm:block">
                            Queue Management System
                        </span>
                    </div>
                </a>

                {{-- User Information and Logout --}}
                <div class="flex items-center gap-3 sm:gap-5">
                {{-- User Profile Dropdown --}}
@auth
    <div class="relative flex items-center gap-3">

        {{-- Clickable Profile --}}
        <a href="{{ route('profile.edit') }}"
           class="flex items-center gap-3 rounded-lg p-2 transition hover:bg-slate-100">

            {{-- Avatar --}}
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>

            {{-- User Name --}}
            <div class="hidden text-right sm:block">
                <p class="text-xs text-slate-500">Signed in as</p>
                <p class="text-sm font-semibold text-slate-800">
                    {{ Auth::user()->name }}
                </p>
            </div>
        </a>

        {{-- Logout Button --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
            >
                Log out
            </button>
        </form>

    </div>
@endauth

                </div>
            </div>
        </nav>

        {{-- Page Heading --}}
        @isset($header)
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        {{-- Page Content --}}
        <main>
            {{ $slot }}
        </main>

    </div>

    <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500">
        <span>© {{ date('Y') }} QFlow</span>
        <span class="mx-2">•</span>
        <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 hover:underline">Privacy Notice</a>
    </footer>

    @include('components.confirmation-modal')

    @if(auth()->check() && in_array(auth()->user()->role, ['student', 'parent', 'alumni', 'teacher']))
        <x-chatbot-widget />
    @endif
</body>
</html>