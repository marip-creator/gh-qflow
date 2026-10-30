<x-guest-layout>
    <x-slot name="title">Log in — QFlow</x-slot>
    <div class="w-full">

        {{-- Back to home link --}}
        <div class="mb-4">
            <a href="{{ url('/') }}"
               class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-blue-600 transition-colors">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to home
            </a>
        </div>

        {{-- QFlow Branding --}}
        <div class="mb-6 sm:mb-8 flex flex-col items-center text-center">
            <a href="{{ url('/') }}" class="inline-block" aria-label="Go to QFlow home">
                <img
                    src="{{ asset('images/qflow-logo.png') }}"
                    alt="QFlow Logo"
                    class="mx-auto mb-3 block h-16 w-16 sm:h-20 sm:w-20 object-contain drop-shadow-sm"
                >
            </a>

            <p class="text-xs sm:text-sm font-medium text-slate-600">
                Queue Management &amp; Records System
            </p>

            <p class="mt-1 text-xs sm:text-sm text-slate-500">
                Smarter queues. Smoother service.
            </p>
        </div>

        {{-- Login Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/50">
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
                    Welcome back
                </h2>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    Sign in to access your QFlow workspace.
                </p>
            </div>

            {{-- Session Status --}}
            <x-auth-session-status
                class="mb-4"
                :status="session('status')"
            />

            <form method="POST" action="{{ route('login') }}">
                @csrf

                {{-- Email --}}
                <div>
                    <x-input-label
                        for="email"
                        :value="__('Email address')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <x-text-input
                        id="email"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        type="email"
                        name="email"
                        :value="old('email')"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="you@example.com"
                    />

                    <x-input-error
                        :messages="$errors->get('email')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Password --}}
                <div class="mt-4 sm:mt-5">
                    <x-input-label
                        for="password"
                        :value="__('Password')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <x-text-input
                        id="password"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                    />

                    <x-input-error
                        :messages="$errors->get('password')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Remember Me & Forgot Password --}}
                <div class="mt-4 sm:mt-5 flex items-center justify-between gap-3 text-xs sm:text-sm">
                    <label for="remember_me" class="inline-flex items-center cursor-pointer">
                        <input
                            id="remember_me"
                            type="checkbox"
                            name="remember"
                            class="rounded border-slate-300 text-blue-600 shadow-sm focus:ring-blue-500"
                        >
                        <span class="ms-2 text-slate-600">
                            Remember me
                        </span>
                    </label>

                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            class="font-medium text-blue-600 hover:text-blue-800 hover:underline"
                        >
                            Forgot password?
                        </a>
                    @endif
                </div>

                {{-- Login Button --}}
                <div class="mt-6 sm:mt-7">
                    <button
                        type="submit"
                        class="block w-full rounded-lg bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white shadow-md transition duration-200 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:bg-blue-800"
                    >
                        Sign in to QFlow
                    </button>
                </div>
            </form>

            {{-- Registration Link --}}
            @if (Route::has('register'))
                <div class="mt-6 border-t border-slate-100 pt-5 text-center text-xs sm:text-sm">
                    <p class="text-slate-600">
                        Don't have an account?
                        <a
                            href="{{ route('register') }}"
                            class="font-semibold text-blue-600 hover:text-blue-800 hover:underline ml-1"
                        >
                            Create account
                        </a>
                    </p>
                </div>
            @endif
        </div>
    </div>
</x-guest-layout>