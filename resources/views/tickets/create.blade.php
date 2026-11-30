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
                            aria-describedby="purpose-error"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">— Select a purpose —</option>
                            @foreach (\App\Support\TicketPurpose::ALL as $purpose)
                                <option value="{{ $purpose }}" @selected(old('purpose') === $purpose)>
                                    {{ $purpose }}
                                </option>
                            @endforeach
                        </select>
                        @error('purpose')
                            <p id="purpose-error" class="mt-1.5 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Notes --}}
                    <div class="mt-5">
                        <label for="notes" class="block font-medium text-slate-700 text-sm">
                            Notes (optional)
                        </label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="3"
                            maxlength="500"
                            aria-describedby="notes-help notes-error"
                            placeholder="Anything Records should know? e.g. scholarship deadline, urgency"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('notes') }}</textarea>
                        <div class="mt-1 flex justify-between gap-3">
                            <p id="notes-help" class="text-xs text-slate-500">Max 500 characters. Do not include passwords or sensitive account details.</p>
                            <p class="text-xs text-slate-500"><span id="notes-count">{{ strlen(old('notes', '')) }}</span>/500</p>
                        </div>
                        @error('notes')
                            <p id="notes-error" class="mt-1.5 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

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
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('form[action="{{ route('tickets.store') }}"]');
            const purpose = document.getElementById('purpose');
            const notes = document.getElementById('notes');
            const count = document.getElementById('notes-count');

            if (notes && count) {
                const updateCount = () => count.textContent = notes.value.length;
                notes.addEventListener('input', updateCount);
                updateCount();
            }

            if (form && purpose) {
                form.addEventListener('submit', (event) => {
                    purpose.setCustomValidity(purpose.value ? '' : 'Please select a ticket purpose.');
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        form.reportValidity();
                    }
                });
                purpose.addEventListener('change', () => purpose.setCustomValidity(''));
            }
        });
    </script>
</x-app-layout>