
<?php

namespace App\Services;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ChatbotService
{
    public function ask(string $message): array
    {
        $cleanMessage = $this->normalize($message);
        $role = Auth::user()?->role;
        $actions = [];
        $matchedFaqId = null;
        $matched = false;

        if ($this->matchesAny($cleanMessage, ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening'])) {
            $reply = 'Hello! I am the QFlow Assistant. I can help with document fees, payment questions, office hours, and how to use the queue system. What would you like to know?';
            $matched = true;
        } elseif ($this->matchesAny($cleanMessage, ['thank you', 'thanks', 'salamat'])) {
            $reply = 'You are welcome! Let me know if you have another question about QFlow.';
            $matched = true;
        } elseif ($this->matchesAny($cleanMessage, ['help', 'what can you do', 'topics', 'options'])) {
            $reply = 'I can answer questions saved in the QFlow FAQ, including fees, payment, and office schedules. You can also ask how to submit a ticket.';
            $matched = true;
        } elseif ($this->matchesAny($cleanMessage, [
            'file a ticket', 'create a ticket', 'make a ticket', 'submit a request',
            'request a document', 'get a ticket', 'queue ticket', 'join the queue',
        ])) {
            if (in_array($role, ['student', 'parent', 'alumni', 'teacher'], true)) {
                $reply = 'You can submit a service request using the ticket form. Select the service you need and submit the form to receive your queue ticket.';
                $actions[] = ['label' => 'Open ticket form', 'url' => route('tickets.create')];
            } elseif (Auth::check()) {
                $reply = 'Ticket creation is available to student, parent, alumni, and teacher accounts. Staff accounts can manage tickets from their assigned dashboard.';
            } else {
                $reply = 'Please sign in with a student, parent, alumni, or teacher account before creating a ticket.';
                $actions[] = ['label' => 'Sign in', 'url' => route('login')];
            }
            $matched = true;
        } else {
            [$bestFaq, $bestScore] = $this->findBestFaq($cleanMessage);

            if ($bestFaq && $bestScore >= 1) {
                $reply = $bestFaq->answer;
                $matchedFaqId = $bestFaq->id;
                $matched = true;
            } else {
                $reply = 'I could not find a matching answer in the QFlow FAQ yet. Try asking about TOR fees, payment processing, or office hours. You can also submit a ticket for assistance.';

                if (in_array($role, ['student', 'parent', 'alumni', 'teacher'], true)) {
                    $actions[] = ['label' => 'Open ticket form', 'url' => route('tickets.create')];
                } elseif (! Auth::check()) {
                    $actions[] = ['label' => 'Sign in', 'url' => route('login')];
                }
            }
        }

        ChatbotLog::create([
            'session_id' => Session::getId(),
            'user_message' => $message,
            'matched_faq_id' => $matchedFaqId,
            'bot_response' => $reply,
            'review_status' => $matchedFaqId !== null ? null : 'pending',
        ]);

        return [
            'reply' => $reply,
            'matched' => $matched,
            'actions' => $actions,
            'quick_replies' => $this->quickReplies(),
        ];
    }

    private function findBestFaq(string $message): array
    {
        $bestFaq = null;
        $highestScore = 0;
        $messageWords = array_unique(array_filter(preg_split('/\s+/', $message) ?: []));

        foreach (ChatbotFaq::query()->where('is_active', true)->get() as $faq) {
            $score = 0;
            $phrases = array_filter(array_map('trim', explode(',', $this->normalize((string) $faq->keywords))));
            $question = $this->normalize((string) $faq->question);

            foreach ($phrases as $phrase) {
                if ($phrase !== '' && Str::contains($message, $phrase)) {
                    $score += 3;
                }
            }

            foreach (array_unique(array_filter(preg_split('/\s+/', $question) ?: [])) as $word) {
                if (mb_strlen($word) > 2 && in_array($word, $messageWords, true)) {
                    $score++;
                }
            }

            if ($score > $highestScore) {
                $highestScore = $score;
                $bestFaq = $faq;
            }
        }

        return [$bestFaq, $highestScore];
    }

    private function normalize(string $value): string
    {
        $value = Str::lower(Str::ascii(trim($value)));
        $value = preg_replace('/[^a-z0-9\s]/', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function matchesAny(string $message, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $phrase = $this->normalize($phrase);

            if ($message === $phrase || Str::startsWith($message, $phrase . ' ')) {
                return true;
            }
        }

        return false;
    }

    private function quickReplies(): array
    {
        return [
            ['label' => 'TOR fees', 'message' => 'How much is a TOR?'],
            ['label' => 'Office hours', 'message' => 'What are your office hours?'],
            ['label' => 'Payment', 'message' => 'How long does payment processing take?'],
            ['label' => 'File a ticket', 'message' => 'I want to file a ticket'],
        ];
    }
}
