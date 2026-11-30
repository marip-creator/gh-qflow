<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotFaq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChatbotKeywordImprovementController extends Controller
{
    /**
     * Append one administrator-reviewed phrase to an active FAQ's keywords.
     * Nothing is changed automatically from analytics; an admin must choose
     * the FAQ and submit the phrase explicitly.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'faq_id' => [
                'required',
                'integer',
                Rule::exists('chatbot_faqs', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'keyword_phrase' => ['required', 'string', 'min:2', 'max:120'],
            'period' => ['nullable', 'in:7,30,90,all'],
        ]);

        // Keep meaningful Unicode letters and digits while removing punctuation
        // that would interfere with the FAQ's comma-separated keyword format.
        $phrase = preg_replace('/[^\p{L}\p{N}\s\'’\-]+/u', ' ', $validated['keyword_phrase'])
            ?? $validated['keyword_phrase'];
        $phrase = Str::squish($phrase);

        if (Str::length($phrase) < 2) {
            return back()
                ->withErrors(['keyword_phrase' => 'Enter a meaningful phrase containing at least two characters.'])
                ->withInput();
        }

        $result = DB::transaction(function () use ($validated, $phrase) {
            $faq = ChatbotFaq::whereKey($validated['faq_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            $keywords = collect(preg_split('/\s*,\s*/u', (string) $faq->keywords, -1, PREG_SPLIT_NO_EMPTY) ?: [])
                ->map(fn ($keyword) => trim($keyword))
                ->filter()
                ->values();

            $phraseKey = $this->normalizeKeyword($phrase);
            $alreadyExists = $keywords->contains(
                fn ($keyword) => $this->normalizeKeyword($keyword) === $phraseKey
            );

            if ($alreadyExists) {
                return 'duplicate';
            }

            $updatedKeywords = $keywords->push($phrase)->implode(', ');

            if (Str::length($updatedKeywords) > 1000) {
                return 'too_long';
            }

            $faq->update(['keywords' => $updatedKeywords]);

            return 'updated';
        });

        $redirect = redirect()->route('admin.chatbot.analytics', [
            'period' => $validated['period'] ?? '30',
        ]);

        if ($result === 'duplicate') {
            return $redirect->with('status', 'That keyword phrase already exists for the selected FAQ. No duplicate was added.');
        }

        if ($result === 'too_long') {
            return back()
                ->withErrors(['keyword_phrase' => 'This FAQ has reached the 1,000-character keyword limit. Shorten or remove an existing keyword before adding another.'])
                ->withInput();
        }

        return $redirect->with('success', 'The reviewed keyword phrase was added to the selected FAQ.');
    }

    private function normalizeKeyword(string $value): string
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;

        return Str::squish($value);
    }
}