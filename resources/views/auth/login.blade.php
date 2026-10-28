
<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center bg-slate-100 px-4 py-10 sm:px-6">

        <div class="w-full max-w-md">

        {{-- QFlow Branding --}}
        <div class="mb-8 flex flex-col items-center text-center">

        <img
        src="{{ asset('images/qflow-logo.png') }}"
        alt="QFlow Logo"
        class="mx-auto mb-3 block h-20 w-20 object-contain"
        >

        <p class="text-sm font-medium text-slate-600">
        Queue Management &amp; Records System
        </p>

        <p class="mt-1 text-sm text-slate-500">
        Smarter queues. Smoother service.
        </p>

        </div>
            {{-- Login Card --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">
                        Welcome back
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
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
                            class="font-medium text-slate-700"
                        />

                        <x-text-input
                            id="email"
                            class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500"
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
                            class="mt-2"
                        />
                    </div>

                    {{-- Password --}}
                    <div class="mt-5">
                        <x-input-label
                            for="password"
                            :value="__('Password')"
                            class="font-medium text-slate-700"
                        />

                        <x-text-input
                            id="password"
                            class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                        />

                        <x-input-error
                            :messages="$errors->get('password')"
                            class="mt-2"
                        />
                    </div>

                    {{-- Remember Me --}}
                    <div class="mt-5 flex items-center justify-between gap-3">
                        <label for="remember_me" class="inline-flex items-center">
                            <input
                                id="remember_me"
                                type="checkbox"
                                name="remember"
                                class="rounded border-slate-300 text-blue-600 shadow-sm focus:ring-blue-500"
                            >

                            <span class="ms-2 text-sm text-slate-600">
                                Remember me
                            </span>
                        </label>

                        @if (Route::has('password.request'))
                            <a
                                href="{{ route('password.request') }}"
                                class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline"
                            >
                                Forgot password?
                            </a>
                        @endif
                    </div>

                    {{-- Login Button --}}
                     <div class="mt-7">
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
                    <div class="mt-6 border-t border-slate-100 pt-5 text-center">
                        <p class="text-sm text-slate-600">
                            Don't have an account?
                            <a
                                href="{{ route('register') }}"
                                class="font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                            >
                                Create account
                            </a>
                        </p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-guest-layout>
