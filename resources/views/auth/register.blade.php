<x-guest-layout>
    <x-slot name="title">Register — QFlow</x-slot>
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

        {{-- Registration Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/50">
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
                    Create an account
                </h2>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500">
                    Register to access your QFlow workspace.
                </p>
            </div>

            <div class="mb-5 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-xs sm:text-sm text-blue-900">
                Before creating an account, please review the
                <a href="{{ route('privacy') }}" class="font-semibold underline underline-offset-2 hover:text-blue-700">QFlow Privacy Notice</a>
                to understand how account and transaction information is used.
            </div>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                {{-- Name --}}
                <div>
                    <x-input-label
                        for="name"
                        :value="__('Full name')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <x-text-input
                        id="name"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        type="text"
                        name="name"
                        :value="old('name')"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Enter your full name"
                    />

                    <x-input-error
                        :messages="$errors->get('name')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Contact Number --}}
                <div class="mt-4">
                    <x-input-label
                        for="contact_number"
                        :value="__('Contact number')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <x-text-input
                        id="contact_number"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        type="tel"
                        name="contact_number"
                        :value="old('contact_number')"
                        autocomplete="tel"
                        placeholder="Enter your contact number"
                    />

                    <x-input-error
                        :messages="$errors->get('contact_number')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- User Role --}}
                <div class="mt-4">
                    <x-input-label
                        for="role"
                        :value="__('I am a...')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <select
                        id="role"
                        name="role"
                        required
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>
                            Student
                        </option>
                        <option value="parent" {{ old('role') == 'parent' ? 'selected' : '' }}>
                            Parent / Guardian
                        </option>
                        <option value="alumni" {{ old('role') == 'alumni' ? 'selected' : '' }}>
                            Alumni
                        </option>
                        {{-- Teacher access is provisioned separately after verification. --}}
                    </select>

                    <p class="mt-1.5 text-xs text-slate-500">
                        Teacher / Faculty accounts are issued separately by the QFlow administrator and cannot be self-selected during public registration.
                    </p>

                    <x-input-error
                        :messages="$errors->get('role')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Email Address --}}
                <div class="mt-4">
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
                        autocomplete="username"
                        placeholder="you@example.com"
                    />

                    <x-input-error
                        :messages="$errors->get('email')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Password --}}
                <div class="mt-4">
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
                        autocomplete="new-password"
                        placeholder="Create a password"
                    />

                    <x-input-error
                        :messages="$errors->get('password')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Confirm Password --}}
                <div class="mt-4">
                    <x-input-label
                        for="password_confirmation"
                        :value="__('Confirm password')"
                        class="font-medium text-slate-700 text-xs sm:text-sm"
                    />

                    <x-text-input
                        id="password_confirmation"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-2.5 sm:py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Re-enter your password"
                    />

                    <x-input-error
                        :messages="$errors->get('password_confirmation')"
                        class="mt-1.5 text-xs"
                    />
                </div>

                {{-- Register Button --}}
                <div class="mt-6 sm:mt-7">
                    <button
                        type="submit"
                        class="block w-full rounded-lg bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white shadow-md transition duration-200 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:bg-blue-800"
                    >
                        Create QFlow Account
                    </button>
                </div>
            </form>

            {{-- Login Link --}}
            <div class="mt-6 border-t border-slate-100 pt-5 text-center text-xs sm:text-sm">
                <p class="text-slate-600">
                    Already have an account?
                    <a
                        href="{{ route('login') }}"
                        class="font-semibold text-blue-600 hover:text-blue-800 hover:underline ml-1"
                    >
                        Sign in
                    </a>
                </p>
            </div>
        </div>
    </div>
</x-guest-layout>