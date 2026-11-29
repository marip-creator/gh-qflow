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

        return view('admin.faqs.index', compact(
            'pendingLogs',
            'faqs',
            'pendingCount',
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