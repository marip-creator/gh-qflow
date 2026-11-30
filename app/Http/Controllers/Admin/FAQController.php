<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FAQController extends Controller
{
    public function index()
    {
        $totalFaqs = ChatbotFaq::count();

        $activeFaqs = ChatbotFaq::where('is_active', true)->count();

        $pendingLogs = ChatbotLog::where('review_status', 'pending')
            ->latest()
            ->paginate(10, ['*'], 'pendingPage');

        $faqs = ChatbotFaq::orderBy('category')
            ->orderBy('question')
            ->paginate(10, ['*'], 'faqPage');

        $pendingCount = ChatbotLog::where('review_status', 'pending')->count();

        // Ambiguous conversations are reviewed separately from genuinely unanswered questions.
        $ambiguousLogs = ChatbotLog::where('review_status', 'ambiguous')
            ->latest()
            ->paginate(10, ['*'], 'ambiguousPage');

        $ambiguousCount = ChatbotLog::where('review_status', 'ambiguous')->count();

        // Attach the saved FAQ candidates in the order produced by the chatbot.
        $candidateIds = collect($ambiguousLogs->items())
            ->flatMap(fn (ChatbotLog $log) => $log->candidate_faq_ids ?? [])
            ->unique()
            ->values();

        $candidateFaqs = ChatbotFaq::whereIn('id', $candidateIds)->get()->keyBy('id');

        $ambiguousLogs->getCollection()->transform(function (ChatbotLog $log) use ($candidateFaqs) {
            $log->candidateFaqs = collect($log->candidate_faq_ids ?? [])
                ->map(fn ($faqId) => $candidateFaqs->get($faqId))
                ->filter()
                ->values();

            return $log;
        });

        return view('admin.faqs.index', compact(
            'pendingLogs',
            'ambiguousLogs',
            'pendingCount',
            'ambiguousCount',
            'faqs',
            'totalFaqs',
            'activeFaqs'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'keywords' => ['required', 'string', 'max:1000'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ]);

        ChatbotFaq::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'FAQ created successfully.');
    }

    public function update(Request $request, ChatbotFaq $faq)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'keywords' => ['required', 'string', 'max:1000'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ]);

        $faq->update($validated);

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'FAQ updated successfully.');
    }

    public function toggle(ChatbotFaq $faq)
    {
        $faq->update([
            'is_active' => !$faq->is_active,
        ]);

        return redirect()
            ->route('admin.faqs')
            ->with(
                'success',
                $faq->is_active
                    ? 'FAQ activated successfully.'
                    : 'FAQ deactivated successfully.'
            );
    }

    public function convert(Request $request, ChatbotLog $log)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'keywords' => ['required', 'string', 'max:1000'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($log, $validated) {
            $lockedLog = ChatbotLog::whereKey($log->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLog->review_status !== 'pending') {
                abort(409, 'This question has already been reviewed.');
            }

            $faq = ChatbotFaq::create([
                ...$validated,
                'is_active' => true,
            ]);

            $lockedLog->update([
                'matched_faq_id' => $faq->id,
                'review_status' => 'converted',
            ]);
        });

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'Unanswered question converted into an active FAQ.');
    }


    /**
     * Mark an ambiguous chatbot log as reviewed without assigning it to a FAQ.
     * The admin has acknowledged the record, but the user's intended topic is
     * not known merely because the record was reviewed.
     */
    public function reviewAmbiguous(ChatbotLog $log)
    {
        $updated = ChatbotLog::whereKey($log->id)
            ->where('review_status', 'ambiguous')
            ->update([
                'review_status' => 'reviewed',
            ]);

        if (!$updated) {
            return redirect()
                ->route('admin.faqs')
                ->with('error', 'This ambiguous question has already been reviewed or is no longer available.');
        }

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'Ambiguous question marked as reviewed. No FAQ was changed.');
    }

    /** Dismiss an ambiguous record while keeping it separate from pending FAQs. */
    public function dismissAmbiguous(ChatbotLog $log)
    {
        $updated = ChatbotLog::whereKey($log->id)
            ->where('review_status', 'ambiguous')
            ->update([
                'review_status' => 'dismissed',
            ]);

        if (!$updated) {
            return redirect()
                ->route('admin.faqs')
                ->with('error', 'This ambiguous question has already been reviewed or is no longer available.');
        }

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'Ambiguous question dismissed.');
    }

    public function dismiss(ChatbotLog $log)
    {
        $updated = ChatbotLog::whereKey($log->id)
            ->where('review_status', 'pending')
            ->update([
                'review_status' => 'dismissed',
            ]);

        if (!$updated) {
            return redirect()
                ->route('admin.faqs')
                ->with('error', 'This question has already been reviewed.');
        }

        return redirect()
            ->route('admin.faqs')
            ->with('success', 'Unanswered question dismissed.');
    }
}