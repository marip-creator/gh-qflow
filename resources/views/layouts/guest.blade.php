<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'QFlow') }}</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"
        rel="stylesheet"
    />

    {{-- Scripts and Styles --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased text-slate-900">
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-10 sm:px-6">


        {{-- Authentication Content --}}
        <main class="w-full sm:max-w-md">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">
                {{ $slot }}
            </div>
        </main>

        {{-- Footer --}}
        <footer class="mt-6 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} QFlow. All rights reserved.
        </footer>

    </div>
</body>
</html>