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
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Scripts and Styles --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased text-slate-900 bg-slate-100 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">
    
    <div class="flex-1 flex flex-col items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
        {{-- Responsive container: compact on mobile, wider and more spacious on desktop --}}
        <main class="w-full max-w-md sm:max-w-lg md:max-w-xl transition-all duration-300">
            {{ $slot }}
        </main>
    </div>

    {{-- Footer --}}
    <footer class="py-4 text-center text-xs text-slate-500">
        <p>&copy; {{ date('Y') }} QFlow. All rights reserved.</p>
        <p class="mt-1">
            <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 hover:underline">Privacy Notice</a>
        </p>
    </footer>

</body>
</html>