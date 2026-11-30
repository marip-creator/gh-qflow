@extends('layouts.admin')

@php($title = 'Chatbot Analytics')

@section('header')
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Chatbot Analytics</h1>
        <p class="text-xs text-slate-500">FAQ matching performance, unanswered requests, and knowledge-base improvement signals.</p>
    </div>
@endsection

@section('content')
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Reporting period</h2>
                <p class="mt-1 text-sm text-slate-500">Choose which chatbot interactions to include in the analysis.</p>
            </div>

            <form method="GET" action="{{ route('admin.chatbot.analytics') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="period" class="mb-1 block text-xs font-semibold text-slate-600">Date range</label>
                    <select id="period" name="period" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                        <option value="7" @selected($period === '7')>Last 7 days</option>
                        <option value="30" @selected($period === '30')>Last 30 days</option>
                        <option value="90" @selected($period === '90')>Last 90 days</option>
                        <option value="all" @selected($period === 'all')>All time</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Apply Filter</button>
            </form>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total interactions</p>
            <p class="mt-2 font-mono text-3xl font-bold text-slate-900">{{ number_format($totalInteractions) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($uniqueSessions) }} unique {{ \Illuminate\Support\Str::plural('session', $uniqueSessions) }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">FAQ answers</p>
            <p class="mt-2 font-mono text-3xl font-bold text-emerald-700">{{ number_format($faqAnsweredCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Messages matched to an FAQ</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unanswered requests</p>
            <p class="mt-2 font-mono text-3xl font-bold text-amber-700">{{ number_format($unansweredCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Includes reviewed historical unanswered requests</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Clarification prompts</p>
            <p class="mt-2 font-mono text-3xl font-bold text-violet-700">{{ number_format($clarificationCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Compound, ambiguous, broad, and office clarification</p>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">FAQ resolution rate</h2>
                    <p class="mt-1 text-sm text-slate-500">Share of FAQ-related requests answered by an existing FAQ.</p>
                </div>
                <span class="font-mono text-3xl font-extrabold text-blue-700">{{ number_format($faqResolutionRate, 1) }}%</span>
            </div>

            <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-blue-600" style="width: {{ min(100, max(0, $faqResolutionRate)) }}%"></div>
            </div>

            <div class="mt-3 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
                <span>{{ number_format($faqAnsweredCount) }} FAQ answers</span>
                <span>{{ number_format($faqEligibleCount) }} FAQ-related requests in denominator</span>
            </div>
            <p class="mt-3 text-xs leading-5 text-slate-500">
                Formula: FAQ answers ÷ (FAQ answers + unanswered requests + FAQ-topic clarifications). Greetings, office-directory responses, ticket guidance, and broad clarification prompts are excluded.
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-bold text-slate-900">Review workload</h2>
            <p class="mt-1 text-sm text-slate-500">Items still waiting for administrator action.</p>
            <p class="mt-3 font-mono text-3xl font-extrabold text-amber-700">{{ number_format($pendingReviewCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">All open unanswered reviews, regardless of date filter</p>
            <a href="{{ route('admin.faqs') }}" class="mt-4 inline-flex text-sm font-semibold text-blue-700 hover:text-blue-800">Open FAQ Management <span class="ml-1" aria-hidden="true">&rarr;</span></a>
            <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">{{ number_format($builtInCount) }} interactions were handled by built-in greeting, office, help, or ticket intents.</p>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Most frequently unanswered questions</h2>
                <p class="mt-1 text-xs text-slate-500">Repeated wording is grouped by case, spacing, and punctuation only—not by semantic meaning. Administrators can selectively add a reviewed phrase to an existing active FAQ.</p>
            </div>
            @if ($unansweredPatterns->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Question phrasing</th>
                                <th class="px-5 py-3 text-right">Count</th>
                                <th class="px-5 py-3 text-right">Latest</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($unansweredPatterns as $pattern)
                                <tr>
                                    <td class="max-w-md px-5 py-3 font-medium text-slate-800">
                                        <p>{{ $pattern['message'] }}</p>
                                        <details class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                            <summary class="cursor-pointer text-xs font-semibold text-blue-700 hover:text-blue-800">
                                                Use this wording to improve an existing FAQ
                                            </summary>
                                            @if ($activeFaqOptions->isNotEmpty())
                                                <form method="POST" action="{{ route('admin.chatbot.keywords.store') }}" class="mt-3 space-y-3">
                                                    @csrf
                                                    <input type="hidden" name="period" value="{{ $period }}">
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Choose the related active FAQ</label>
                                                        <select name="faq_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                                                            <option value="">Select an FAQ</option>
                                                            @foreach ($activeFaqOptions as $faqOption)
                                                                <option value="{{ $faqOption->id }}">{{ ucfirst($faqOption->category) }} — {{ $faqOption->question }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Keyword phrase to add</label>
                                                        <input
                                                            type="text"
                                                            name="keyword_phrase"
                                                            value="{{ \Illuminate\Support\Str::limit($pattern['message'], 120, '') }}"
                                                            maxlength="120"
                                                            required
                                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700"
                                                        >
                                                        <p class="mt-1 text-[11px] leading-4 text-slate-500">Edit this into a short, meaningful phrase. Avoid adding the entire question when a few specific words are enough.</p>
                                                    </div>
                                                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                                                        Add keyword phrase
                                                    </button>
                                                </form>
                                            @else
                                                <p class="mt-2 text-xs text-slate-500">There are no active FAQs to improve. Activate or create an FAQ first.</p>
                                            @endif
                                        </details>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-mono font-bold text-amber-700">{{ number_format($pattern['count']) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-xs text-slate-500">{{ $pattern['latest_at']?->format('M d, Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-5 py-10 text-center text-sm text-slate-500">No unanswered requests were recorded in this period.</div>
            @endif
            <div class="border-t border-slate-100 px-5 py-3">
                <a href="{{ route('admin.faqs') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-800">Review unanswered questions or create a new FAQ</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Commonly confused FAQ topics</h2>
                <p class="mt-1 text-xs text-slate-500">FAQ pairs that the chatbot repeatedly offered as clarification choices.</p>
            </div>
            @if ($confusionPairs->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($confusionPairs as $pair)
                        <div class="flex items-start justify-between gap-4 px-5 py-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800">{{ $pair['first']->question }}</p>
                                <p class="my-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Often confused with</p>
                                <p class="text-sm font-semibold text-slate-800">{{ $pair['second']->question }}</p>
                            </div>
                            <span class="whitespace-nowrap rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-800">{{ number_format($pair['count']) }} times</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-10 text-center text-sm text-slate-500">No FAQ-topic clarification pairs were recorded in this period.</div>
            @endif
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">FAQs needing a closer keyword review</h2>
                <p class="mt-1 text-xs text-slate-500">Flags FAQs with at least three matches and an average accepted-match confidence below 65%.</p>
            </div>
            @if ($keywordReviewFaqs->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">FAQ</th>
                                <th class="px-5 py-3 text-right">Matches</th>
                                <th class="px-5 py-3 text-right">Avg. confidence</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($keywordReviewFaqs as $row)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-semibold text-slate-800">{{ $row['faq']->question }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ ucfirst($row['faq']->category) }} · {{ $row['low_confidence_count'] }} lower-confidence matches</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-mono text-slate-700">{{ number_format($row['match_count']) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-mono font-bold text-amber-700">{{ number_format($row['average_confidence'] * 100, 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">No FAQs meet the review threshold</p>
                    <p class="mt-1 text-xs text-slate-500">This can mean matching confidence is healthy or there is not yet enough interaction data.</p>
                </div>
            @endif
            <div class="border-t border-slate-100 px-5 py-3">
                <a href="{{ route('admin.faqs') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-800">Review FAQ keywords</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Most-used FAQs</h2>
                <p class="mt-1 text-xs text-slate-500">FAQs that received the most matched requests in the selected period.</p>
            </div>
            @if ($topMatchedFaqs->isNotEmpty())
                @php($maxFaqMatches = max(1, (int) $topMatchedFaqs->max('match_count')))
                <div class="space-y-4 p-5">
                    @foreach ($topMatchedFaqs as $row)
                        <div>
                            <div class="mb-1 flex items-start justify-between gap-3">
                                <span class="text-sm font-medium text-slate-800">{{ $row['faq']->question }}</span>
                                <span class="whitespace-nowrap font-mono text-sm font-bold text-slate-700">{{ number_format($row['match_count']) }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-blue-600" style="width: {{ ($row['match_count'] / $maxFaqMatches) * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-10 text-center text-sm text-slate-500">No FAQ matches were recorded in this period.</div>
            @endif
        </div>
    </section>

    <p class="text-xs leading-5 text-slate-500">
        Interpretation note: these are diagnostic indicators, not proof that an FAQ is incorrect. Low confidence, repeated unanswered wording, and frequent clarification pairs should be reviewed against the actual questions before changing official FAQ answers or keywords.
    </p>
@endsection