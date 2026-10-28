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

            {{-- Registration Card --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">
                        Create an account
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Register to access your QFlow workspace.
                    </p>
                </div>

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    {{-- Name --}}
                    <div>
                        <x-input-label
                            for="name"
                            :value="__('Full name')"
                            class="font-medium text-slate-700"
                        />

                        <x-text-input
                            id="name"
                            class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500"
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
                            class="mt-2"
                        />
                    </div>

                    {{-- Contact Number --}}
                    <div class="mt-4">
                        <x-input-label
                            for="contact_number"
                            :value="__('Contact number')"
                            class="font-medium text-slate-700"
                        />

                        <x-text-input
                            id="contact_number"
                            class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            type="tel"
                            name="contact_number"
                            :value="old('contact_number')"
                            autocomplete="tel"
                            placeholder="Enter your contact number"
                        />

                        <x-input-error
                            :messages="$errors->get('contact_number')"
                            class="mt-2"
                        />
                    </div>

                    {{-- Email Address --}}
                    <div class="mt-4">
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
                            autocomplete="username"
                            placeholder="you@example.com"
                        />

                        <x-input-error
                            :messages="$errors->get('email')"
                            class="mt-2"
                        />
                    </div>

                    {{-- Password --}}
                    <div class="mt-4">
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
                            autocomplete="new-password"
                            placeholder="Create a password"
                        />

                        <x-input-error
                            :messages="$errors->get('password')"
                            class="mt-2"
                        />
                    </div>

                    {{-- Confirm Password --}}
                    <div class="mt-4">
                        <x-input-label
                            for="password_confirmation"
                            :value="__('Confirm password')"
                            class="font-medium text-slate-700"
                        />

                        <x-text-input
                            id="password_confirmation"
                            class="mt-2 block w-full rounded-lg border-slate-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Re-enter your password"
                        />

                        <x-input-error
                            :messages="$errors->get('password_confirmation')"
                            class="mt-2"
                        />
                    </div>

                    {{-- Register Button --}}
                    <div class="mt-7">
                        <button
                            type="submit"
                            class="block w-full rounded-lg bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white shadow-md transition duration-200 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:bg-blue-800"
                        >
                            Create QFlow Account
                        </button>
                    </div>
                </form>

                {{-- Login Link --}}
                <div class="mt-6 border-t border-slate-100 pt-5 text-center">
                    <p class="text-sm text-slate-600">
                        Already have an account?

                        <a
                            href="{{ route('login') }}"
                            class="font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                        >
                            Sign in
                        </a>
                    </p>
                </div>
            </div>

        </div>
    </div>
</x-guest-layout>