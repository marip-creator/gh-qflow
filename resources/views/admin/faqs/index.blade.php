@extends('layouts.admin')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            FAQ Management
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Review unanswered and ambiguous chatbot questions, and manage knowledge base entries.
        </p>
    </div>
@endsection

@section('content')

    {{-- Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pending Questions</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">
                {{ $pendingCount }}
            </p>
        </div>

        <a href="#ambiguous-questions" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:bg-slate-50">
            <p class="text-sm font-medium text-slate-500">Ambiguous Questions</p>
            <p class="mt-2 text-3xl font-bold text-violet-700">
                {{ $ambiguousCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Needs administrator review</p>
        </a>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total FAQs</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">
                {{ $totalFaqs }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Active FAQs</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">
                {{ $activeFaqs }}
            </p>
        </div>
    </div>

    {{-- Unanswered Questions --}}
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Unanswered Questions
                </h2>
                <p class="text-sm text-slate-500">
                    Questions the chatbot could not match to an active FAQ.
                </p>
            </div>

            <span class="w-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">
                {{ $pendingCount }} Pending
            </span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($pendingLogs as $log)
                <div class="p-5">
                    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">
                                {{ $log->user_message }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Received {{ $log->created_at->format('M d, Y h:i A') }}
                                · Session: {{ $log->session_id }}
                            </p>
                        </div>

                        <span class="w-fit rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                            Pending Review
                        </span>
                    </div>

                    <details class="rounded-lg border border-slate-200 bg-slate-50">
                        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-blue-700 hover:text-blue-800">
                            Convert this question into an FAQ
                        </summary>

                        <form
                            method="POST"
                            action="{{ route('admin.faqs.convert', $log) }}"
                            class="space-y-4 border-t border-slate-200 p-4"
                        >
                            @csrf

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Category
                                </label>
                                <input
                                    type="text"
                                    name="category"
                                    value="general"
                                    maxlength="50"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="e.g. enrollment, payments, records"
                                >
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Keywords
                                </label>
                                <input
                                    type="text"
                                    name="keywords"
                                    required
                                    maxlength="1000"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="e.g. enrollment, requirements, enroll"
                                >
                                <p class="mt-1 text-xs text-slate-500">
                                    Separate keywords with commas.
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    FAQ Question
                                </label>
                                <input
                                    type="text"
                                    name="question"
                                    value="{{ $log->user_message }}"
                                    maxlength="255"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Answer
                                </label>
                                <textarea
                                    name="answer"
                                    rows="4"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Write the official answer that the chatbot should provide..."
                                ></textarea>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="submit"
                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                                >
                                    Convert to FAQ
                                </button>
                            </div>
                        </form>
                    </details>

                    <form
                        method="POST"
                        action="{{ route('admin.faqs.dismiss', $log) }}"
                        class="mt-3"
                        data-confirm-title="Dismiss unanswered question?"
                        data-confirm-message="This question will be dismissed and will no longer appear in the pending review list. Continue?"
                        data-confirm-label="Dismiss Question"
                        data-confirm-tone="danger"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="text-sm font-semibold text-red-600 hover:text-red-700"
                        >
                            Dismiss Question
                        </button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-12 text-center">
                    <p class="font-semibold text-slate-700">
                        No pending unanswered questions
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        New unmatched chatbot questions will appear here.
                    </p>
                </div>
            @endforelse
        </div>

        @if ($pendingLogs->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $pendingLogs->withQueryString()->links() }}
            </div>
        @endif
    </section>


    {{-- Ambiguous Questions --}}
    <section id="ambiguous-questions" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Ambiguous Questions</h2>
                <p class="text-sm text-slate-500">
                    Questions that matched multiple topics or needed clarification. These are not treated as unanswered FAQ requests.
                </p>
            </div>

            <span class="w-fit rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700">
                {{ $ambiguousCount }} Needs Review
            </span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($ambiguousLogs as $log)
                <article class="space-y-4 p-5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $log->user_message }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Received {{ $log->created_at->format('M d, Y h:i A') }}
                                · Session: {{ $log->session_id }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-fit rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-700">
                                {{ \Illuminate\Support\Str::headline($log->intent_type ?? 'ambiguous') }}
                            </span>
                            @if (!is_null($log->confidence_score))
                                <span class="w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    Confidence: {{ number_format($log->confidence_score * 100, 0) }}%
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Chatbot clarification</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $log->bot_response }}</p>
                    </div>

                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-slate-800">Detected FAQ candidates</h3>
                        @if ($log->candidateFaqs->isNotEmpty())
                            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                                @foreach ($log->candidateFaqs as $candidateFaq)
                                    <div class="rounded-lg border border-slate-200 p-4">
                                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                {{ $candidateFaq->category }}
                                            </span>
                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $candidateFaq->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $candidateFaq->is_active ? 'Active FAQ' : 'Inactive FAQ' }}
                                            </span>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $candidateFaq->question }}</p>
                                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($candidateFaq->answer, 280) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                                No specific FAQ candidate was saved. This was a general clarification request.
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                        <form method="POST" action="{{ route('admin.faqs.ambiguous.review', $log) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                Mark as Reviewed
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.faqs.ambiguous.dismiss', $log) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Dismiss
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">No ambiguous questions to review</p>
                    <p class="mt-1 text-xs text-slate-500">New clarification requests will appear here separately from unanswered questions.</p>
                </div>
            @endforelse
        </div>

        @if ($ambiguousLogs->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $ambiguousLogs->withQueryString()->links() }}
            </div>
        @endif
    </section>

    {{-- Create FAQ --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-900">Add New FAQ</h2>
            <p class="text-sm text-slate-500">
                Add an official question and answer to the chatbot knowledge base.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.faqs.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Category
                </label>
                <input
                    type="text"
                    name="category"
                    value="{{ old('category', 'general') }}"
                    maxlength="50"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="e.g. enrollment"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Keywords
                </label>
                <input
                    type="text"
                    name="keywords"
                    value="{{ old('keywords') }}"
                    maxlength="1000"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="enrollment, requirements, enroll"
                >
            </div>

            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Question
                </label>
                <input
                    type="text"
                    name="question"
                    value="{{ old('question') }}"
                    maxlength="255"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="Enter the frequently asked question"
                >
            </div>

            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Answer
                </label>
                <textarea
                    name="answer"
                    rows="4"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="Enter the official answer"
                >{{ old('answer') }}</textarea>
            </div>

            <div class="md:col-span-2">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Add FAQ
                </button>
            </div>
        </form>
    </section>

    {{-- Existing FAQs --}}
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-lg font-bold text-slate-900">Manage Existing FAQs</h2>
            <p class="text-sm text-slate-500">
                Edit FAQ details or activate and deactivate chatbot responses.
            </p>
        </div>

        <div class="divide-y divide-slate-200">
            @forelse ($faqs as $faq)
                <div class="p-5">
                    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-bold text-slate-900">
                                {{ $faq->question }}
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Category: {{ $faq->category }}
                                · ID: {{ $faq->id }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-3 py-1 text-xs font-bold
                                {{ $faq->is_active
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-slate-200 text-slate-600' }}">
                                {{ $faq->is_active ? 'Active' : 'Inactive' }}
                            </span>

                            <form
                                method="POST"
                                action="{{ route('admin.faqs.toggle', $faq) }}"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    {{ $faq->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <details class="rounded-lg border border-slate-200">
                        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-blue-700">
                            Edit FAQ
                        </summary>

                        <form
                            method="POST"
                            action="{{ route('admin.faqs.update', $faq) }}"
                            class="grid grid-cols-1 gap-4 border-t border-slate-200 p-4 md:grid-cols-2"
                        >
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Category
                                </label>
                                <input
                                    type="text"
                                    name="category"
                                    value="{{ $faq->category }}"
                                    maxlength="50"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Keywords
                                </label>
                                <input
                                    type="text"
                                    name="keywords"
                                    value="{{ $faq->keywords }}"
                                    maxlength="1000"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Question
                                </label>
                                <input
                                    type="text"
                                    name="question"
                                    value="{{ $faq->question }}"
                                    maxlength="255"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-sm font-semibold text-slate-700">
                                    Answer
                                </label>
                                <textarea
                                    name="answer"
                                    rows="4"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >{{ $faq->answer }}</textarea>
                            </div>

                            <div class="md:col-span-2">
                                <button
                                    type="submit"
                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                                >
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </details>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-slate-500">
                    No FAQs have been created yet.
                </div>
            @endforelse
        </div>

        @if ($faqs->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $faqs->withQueryString()->links() }}
            </div>
        @endif
    </section>

@endsection