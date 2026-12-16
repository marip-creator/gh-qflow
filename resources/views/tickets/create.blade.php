<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                File a Ticket
            </h2>
            <p class="text-sm text-slate-500">
                Submit a service request — Records will call your number.
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/50">

                @if ($errors->any())
                    <div class="mb-6 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('tickets.store') }}">
                    @csrf

                    {{-- Purpose --}}
                    <div>
                        <label for="purpose" class="block font-medium text-slate-700 text-sm">
                            Purpose <span class="text-red-500">*</span>
                        </label>
                        <select
                            name="purpose"
                            id="purpose"
                            required
                            class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">— Select a purpose —</option>
                            @foreach (\App\Support\TicketPurpose::ALL as $purpose)
                                <option value="{{ $purpose }}" @selected(old('purpose') === $purpose)>
                                    {{ $purpose }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Notes --}}
                    <div class="mt-5">
                        <label for="notes" class="block font-medium text-slate-700 text-sm">
                            Notes
                            <span id="notes-required-indicator" class="text-red-500" hidden>*</span>
                            <span id="notes-optional-indicator" class="text-slate-400">(optional)</span>
                        </label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="3"
                            maxlength="500"
                            placeholder="Anything Records should know? e.g. scholarship deadline, urgency"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('notes') }}</textarea>
                        <p id="notes-required-help" class="mt-1 text-xs text-red-600" hidden>
                            Please describe the specific document or request when selecting Others.
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Max 500 characters.</p>
                        <p class="mt-2 text-xs text-slate-500">
                            Include only details needed for this request. Do not enter passwords, government ID numbers,
                            bank/card details, or unrelated sensitive information.
                        </p>
                    </div>

                    <p class="mt-5 text-xs text-slate-500">
                        Ticket details are used to process and track this request. See the
                        <a href="{{ route('privacy') }}" class="font-semibold text-blue-700 underline underline-offset-2">QFlow Privacy Notice</a>.
                    </p>

                    {{-- Actions --}}
                    <div class="mt-8 flex flex-col sm:flex-row gap-3">
                        <button
                            type="submit"
                            class="flex-1 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-md hover:bg-blue-700 transition"
                        >
                            Submit Ticket
                        </button>
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex-1 rounded-lg border border-slate-300 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
                        >
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const purpose = document.getElementById('purpose');
            const notes = document.getElementById('notes');
            const requiredIndicator = document.getElementById('notes-required-indicator');
            const optionalIndicator = document.getElementById('notes-optional-indicator');
            const requiredHelp = document.getElementById('notes-required-help');

            function updateNotesRequirement() {
                const isOthers = purpose.value === 'Others';

                notes.required = isOthers;
                requiredIndicator.hidden = !isOthers;
                optionalIndicator.hidden = isOthers;
                requiredHelp.hidden = !isOthers;

                notes.placeholder = isOthers
                    ? 'Describe the specific document or request.'
                    : 'Anything Records should know? e.g. scholarship deadline, urgency';
            }

            purpose.addEventListener('change', updateNotesRequirement);
            updateNotesRequirement();
        });
    </script>
</x-app-layout>