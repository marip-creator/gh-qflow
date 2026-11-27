<?php

namespace App\Services;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ChatbotService
{
    public function ask(string $message): array
    {
        // 1. Clean the message
        $cleanMessage = Str::lower(trim($message));
        
        // 2. Fetch all active FAQs
        $faqs = ChatbotFaq::where('is_active', true)->get();
        
        $bestMatch = null;
        $highestScore = 0;

        // 3. Score each FAQ based on keyword overlaps
        foreach ($faqs as $faq) {
            $keywords = array_map('trim', explode(',', Str::lower($faq->keywords)));
            $score = 0;

            foreach ($keywords as $keyword) {
                // If the keyword exists in the message, add to score
                if (str_contains($cleanMessage, $keyword)) {
                    $score++;
                }
            }

            if ($score > $highestScore) {
                $highestScore = $score;
                $bestMatch = $faq;
            }
        }

        // 4. Determine response (Threshold is 1 matched keyword)
        $isMatched = $highestScore >= 1 && $bestMatch !== null;
        $reply = $isMatched ? $bestMatch->answer : "I'm not sure about that. Would you like to:";
        
        // 5. Log the query
        ChatbotLog::create([
            'session_id' => Session::getId(),
            'user_message' => $message,
            'matched_faq_id' => $isMatched ? $bestMatch->id : null,
            'bot_response' => $reply,
            'review_status' => $isMatched ? null : 'pending',
        ]);

        // 6. Return response
        return [
            'reply' => $reply,
            'matched' => $isMatched,
            // If unmatched, provide fallback buttons
            'fallback' => !$isMatched ? [
                ['label' => 'File a Ticket', 'action' => route('tickets.create')],
                ['label' => 'Office Hours', 'action' => '#'], // Placeholder
                ['label' => 'Contact Staff', 'action' => '#'], // Placeholder
            ] : []
        ];
    }
}