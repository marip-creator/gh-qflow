<?php

namespace App\Services;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Support\OfficeDirectory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ChatbotService
{
    private const MINIMUM_FAQ_SCORE = 4.0;
    private const MINIMUM_SCORE_GAP = 1.5;

    private const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'you', 'your', 'what', 'when',
        'where', 'how', 'does', 'do', 'can', 'is', 'a', 'an', 'of',
        'to', 'in', 'on', 'my', 'me', 'i', 'it', 'be', 'with', 'this',
        'that', 'please', 'much', 'long', 'ba', 'ang', 'ng', 'sa',
        'mga', 'ano', 'paano', 'saan', 'ako', 'ko', 'mo', 'ni',
    ];

    public function ask(string $message): array
    {
        $clean = $this->normalize($message);
        $role = Auth::user()?->role;
        $matchedFaqId = null;
        $matched = false;
        $reviewStatus = null;
        $intentType = 'unclassified';
        $confidence = 0.0;
        $candidateIds = [];
        $actions = [];
        $quickReplies = $this->mainMenu();

        // Built-in office data always comes from OfficeDirectory, not FAQ text.
        $officeRequest = $this->officeIntent($clean);

        if ($officeRequest !== null) {
            $reply = $officeRequest['reply'];
            $quickReplies = $officeRequest['quick_replies'] ?? [];
            $intentType = $officeRequest['intent_type'];
            $confidence = 1.0;
            if (Str::endsWith($intentType, 'clarification')) {
                $reviewStatus = 'ambiguous';
            } else {
                $matched = true;
            }
        } elseif ($this->isGreeting($clean)) {
            $reply = 'Hello! I am the QFlow Assistant. I can help with school service FAQs, office schedules, contact information, and ticket requests. How may I assist you?';
            $matched = true;
            $intentType = 'greeting';
            $confidence = 1.0;
        } elseif ($this->isCourtesy($clean)) {
            $reply = 'You are welcome! Please let me know if you need further assistance.';
            $matched = true;
            $intentType = 'courtesy';
            $confidence = 1.0;
            $quickReplies = [];
        } elseif ($this->isHelpRequest($clean)) {
            $reply = 'I can help you find information about school services, office schedules, contact numbers, and QFlow ticket requests. Please select an option below.';
            $matched = true;
            $intentType = 'help';
            $confidence = 1.0;
        } elseif ($this->isTicketRequest($clean)) {
            $matched = true;
            $intentType = 'ticket_request';
            $confidence = 1.0;

            if (in_array($role, ['student', 'parent', 'alumni', 'teacher'], true)) {
                $reply = 'To request a service, open the ticket form, select your service, and submit the required information.';
                $actions[] = ['label' => 'Open Ticket Form', 'url' => route('tickets.create')];
            } elseif (! Auth::check()) {
                $reply = 'Please sign in with an eligible account to submit a service request.';
                $actions[] = ['label' => 'Sign In', 'url' => route('login')];
            } else {
                $reply = 'Ticket requests are available to student, parent, alumni, and teacher accounts. Staff may use their assigned dashboards to manage transactions.';
            }
            $quickReplies = [];
        } else {
            $ranked = $this->rankFaqs($clean);
            $eligible = array_values(array_filter(
                $ranked,
                fn (array $item) => $item['score'] >= self::MINIMUM_FAQ_SCORE
            ));
            $best = $ranked[0] ?? null;
            $second = $ranked[1] ?? null;
            $confidence = $best['score'] ?? 0.0;

            // Two independently strong topics in one message: ask which to handle first.
            if (
                count($eligible) >= 2
                && $this->isCompoundRequest($clean, $eligible[0], $eligible[1])
            ) {
                // For compound requests, present topics in the order the user
                // mentioned them rather than the order produced by FAQ scoring.
                // This avoids a broadly matching keyword (for example, "pay")
                // pushing a later topic ahead of the first topic in the message.
                $compoundCandidates = $eligible;
                usort($compoundCandidates, function (array $a, array $b) use ($clean): int {
                    $aPosition = $this->firstEvidencePosition($clean, $a['faq']);
                    $bPosition = $this->firstEvidencePosition($clean, $b['faq']);

                    return $aPosition !== $bPosition
                        ? ($aPosition <=> $bPosition)
                        : ($b['score'] <=> $a['score']);
                });

                $first = $compoundCandidates[0]['faq'];
                $secondFaq = $compoundCandidates[1]['faq'];
                $candidateIds = [$first->id, $secondFaq->id];
                $intentType = 'compound_clarification';
                $reviewStatus = 'ambiguous';
                $reply = 'I can help with both topics. Which would you like me to answer first?';
                $quickReplies = [
                    ['label' => $this->shortLabel($first), 'message' => $first->question],
                    ['label' => $this->shortLabel($secondFaq), 'message' => $secondFaq->question],
                ];
            } elseif (
                $best !== null
                && $best['score'] >= self::MINIMUM_FAQ_SCORE
                && $second !== null
                && $second['score'] >= self::MINIMUM_FAQ_SCORE
                && ($best['score'] - $second['score']) < self::MINIMUM_SCORE_GAP
            ) {
                $candidateIds = [$best['faq']->id, $second['faq']->id];
                $intentType = 'ambiguous_faq';
                $reviewStatus = 'ambiguous';
                $reply = 'I found a few topics that may match your question. Which one do you mean?';
                $quickReplies = [
                    ['label' => $this->shortLabel($best['faq']), 'message' => $best['faq']->question],
                    ['label' => $this->shortLabel($second['faq']), 'message' => $second['faq']->question],
                ];
            } elseif ($best !== null && $best['score'] >= self::MINIMUM_FAQ_SCORE) {
                $reply = $best['faq']->answer;
                $matchedFaqId = $best['faq']->id;
                $candidateIds = [$matchedFaqId];
                $matched = true;
                $intentType = 'faq';
                $confidence = min(1.0, $best['score'] / 10);
                $quickReplies = $this->mainMenu();
            } elseif ($this->isBroadRequest($clean)) {
                $intentType = 'broad_clarification';
                $reviewStatus = 'ambiguous';
                $reply = 'I can help. Are you asking about fees, payment, requirements, office contact information, or creating a ticket?';
                $quickReplies = [
                    ['label' => 'TOR Fees', 'message' => 'How much is a TOR?'],
                    ['label' => 'Payment', 'message' => 'How do I pay for my documents?'],
                    ['label' => 'Requirements', 'message' => 'What are the requirements for requesting a TOR?'],
                    ['label' => 'Contact an Office', 'message' => 'Contact Staff'],
                    ['label' => 'Create a Ticket', 'message' => 'I want to file a ticket'],
                ];
            } else {
                $intentType = 'unanswered';
                $reviewStatus = 'pending';
                $reply = 'Thank you for your inquiry. I could not find a verified answer in the current QFlow FAQ. You may rephrase your question or select an assistance option below.';
                $quickReplies = $this->mainMenu();

                if (in_array($role, ['student', 'parent', 'alumni', 'teacher'], true)) {
                    $actions[] = ['label' => 'File a Ticket', 'url' => route('tickets.create')];
                } elseif (! Auth::check()) {
                    $actions[] = ['label' => 'Sign In to File a Ticket', 'url' => route('login')];
                }
            }
        }

        ChatbotLog::create([
            'session_id' => Session::getId(),
            'user_message' => $message,
            'matched_faq_id' => $matchedFaqId,
            'bot_response' => $reply,
            'review_status' => $reviewStatus,
            'intent_type' => $intentType,
            'confidence_score' => round($confidence, 3),
            'candidate_faq_ids' => $candidateIds ?: null,
        ]);

        return [
            'reply' => $reply,
            'matched' => $matched,
            'actions' => $actions,
            'quick_replies' => $quickReplies,
        ];
    }

    private function officeIntent(string $message): ?array
    {
        $office = $this->detectOffice($message);
        $asksContact = $this->hasAny($message, [
            'contact', 'phone', 'telephone', 'number', 'numero', 'call',
            ' tawag', 'contact number', 'contact details',
        ]);
        $asksHours = $this->hasAny($message, [
            'hours', 'schedule', 'open', 'close', 'closing', 'operating',
            'oras', 'bukas', 'sabado', 'linggo', 'saturday', 'sunday',
            'weekday', 'weekdays',
        ]);

        if ($office !== null && $asksContact) {
            return [
                'reply' => OfficeDirectory::contact($office),
                'quick_replies' => OfficeDirectory::menu(),
                'intent_type' => 'office_contact',
            ];
        }

        if ($office !== null && $asksHours) {
            return [
                'reply' => OfficeDirectory::hours($office),
                'quick_replies' => OfficeDirectory::hoursMenu(),
                'intent_type' => 'office_hours',
            ];
        }

        if ($office === null && $asksContact) {
            return [
                'reply' => 'Which office would you like to contact? Please select a station below.',
                'quick_replies' => OfficeDirectory::menu(),
                'intent_type' => 'office_contact_clarification',
            ];
        }

        if ($office === null && $asksHours) {
            return [
                'reply' => OfficeDirectory::hours() . "\n\nSelect a station for its schedule.",
                'quick_replies' => OfficeDirectory::hoursMenu(),
                'intent_type' => 'office_hours',
            ];
        }

        return null;
    }

    private function detectOffice(string $message): ?string
    {
        if ($this->hasAny($message, ['records', 'registrar', 'registry'])) {
            return 'records';
        }
        if ($this->hasAny($message, ['cashier', 'cash'])) {
            return 'cashier';
        }
        if ($this->hasAny($message, ['accounting', 'accountant', 'kwenta'])) {
            return 'accounting';
        }
        return null;
    }

    private function rankFaqs(string $message): array
    {
        $ranked = [];
        $messageWords = array_unique($this->meaningfulWords($message));

        foreach (ChatbotFaq::query()->where('is_active', true)->get() as $faq) {
            $question = $this->normalize((string) $faq->question);
            $questionWords = array_unique($this->meaningfulWords($question));
            $keywords = array_unique(array_filter(array_map(
                fn ($keyword) => $this->normalize($keyword),
                explode(',', (string) $faq->keywords)
            )));
            $score = 0.0;
            $matchedKeywordCount = 0;

            if ($message === $question) {
                $score += 10.0;
            }

            foreach ($keywords as $keyword) {
                if ($keyword !== '' && $this->keywordMatches($message, $keyword)) {
                    $score += 4.0;
                    $matchedKeywordCount++;
                }
            }

            $overlap = count(array_intersect($questionWords, $messageWords));
            if (count($questionWords) > 0) {
                $coverage = $overlap / count($questionWords);
                $score += $overlap * 0.8;
                $score += $coverage * 2.0;
            }

            if ($score > 0) {
                $ranked[] = [
                    'faq' => $faq,
                    'score' => $score,
                    'keyword_matches' => $matchedKeywordCount,
                    'token_overlap' => $overlap,
                ];
            }
        }

        usort($ranked, function (array $a, array $b): int {
            $scoreCompare = $b['score'] <=> $a['score'];
            return $scoreCompare !== 0
                ? $scoreCompare
                : ($b['keyword_matches'] <=> $a['keyword_matches']);
        });

        return $ranked;
    }

    private function isCompoundRequest(string $message, array $first, array $second): bool
    {
        $connector = $this->hasAny($message, [
            ' and ', ' & ', ' also ', ' plus ', ' as well as ',
            ' at the same time ', ' pati ', ' saka ', ' tsaka ',
        ]);

        return $connector
            && $first['score'] >= self::MINIMUM_FAQ_SCORE
            && $second['score'] >= self::MINIMUM_FAQ_SCORE;
    }

    /** Return the earliest position of a FAQ-related word in the message. */
    private function firstEvidencePosition(string $message, ChatbotFaq $faq): int
    {
        $phrases = array_merge(
            [(string) $faq->question],
            explode(',', (string) $faq->keywords)
        );
        $positions = [];

        foreach ($phrases as $phrase) {
            foreach ($this->meaningfulWords($this->normalize($phrase)) as $term) {
                $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '(?![\p{L}\p{N}])/u';

                if (preg_match($pattern, $message, $matches, PREG_OFFSET_CAPTURE) === 1) {
                    $positions[] = $matches[0][1];
                }
            }
        }

        return $positions === [] ? PHP_INT_MAX : min($positions);
    }

    private function shortLabel(ChatbotFaq $faq): string
    {
        $category = trim((string) $faq->category);
        if ($category !== '') {
            return Str::title(str_replace(['_', '-'], ' ', $category));
        }
        return Str::limit((string) $faq->question, 32, '…');
    }

    private function isGreeting(string $message): bool
    {
        return $this->matchesAny($message, [
            'hello', 'hi', 'hey', 'good morning', 'good afternoon',
            'good evening', 'kumusta', 'maayong adlaw',
        ]);
    }

    private function isCourtesy(string $message): bool
    {
        return $this->matchesAny($message, [
            'thank you', 'thanks', 'salamat', 'daghang salamat',
        ]);
    }

    private function isHelpRequest(string $message): bool
    {
        return $this->matchesAny($message, [
            'help', 'what can you do', 'what can you help me with',
            'topics', 'options', 'main menu', 'unsa imong matabang',
        ]);
    }

    private function isTicketRequest(string $message): bool
    {
        return $this->hasAny($message, [
            'file a ticket', 'create a ticket', 'make a ticket',
            'submit a request', 'create a service request',
            'request a document', 'get a ticket',
            'join the queue', 'mag file og ticket', 'maghimo og ticket',
        ]);
    }

    private function isBroadRequest(string $message): bool
    {
        return $this->matchesAny($message, [
            'i need a document', 'i need document', 'i need help',
            'document please', 'school document', 'gusto ko og document',
        ]);
    }

    private function meaningfulWords(string $value): array
    {
        $words = preg_split('/\s+/', $value) ?: [];
        return array_values(array_filter(
            $words,
            fn ($word) => mb_strlen($word) > 2
                && ! in_array($word, self::STOP_WORDS, true)
        ));
    }

    /** Unicode-aware normalization preserves Filipino and Cebuano terms. */
    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(["’", '`'], "'", $value);
        $value = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $value) ?? $value;
        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function keywordMatches(string $message, string $keyword): bool
    {
        if ($this->containsPhrase($message, $keyword)) {
            return true;
        }

        // Allow harmless words between the meaningful terms in a keyword.
        // Example: "price of transcript" also matches "price of my transcript".
        $terms = $this->meaningfulWords($keyword);
        if (count($terms) === 1) {
            return $this->containsPhrase($message, $terms[0]);
        }
        if (count($terms) < 2) {
            return false;
        }

        $messageTerms = preg_split('/\s+/', $message) ?: [];
        $position = -1;
        foreach ($terms as $term) {
            $found = false;
            for ($i = $position + 1; $i < count($messageTerms); $i++) {
                if ($messageTerms[$i] === $term) {
                    $position = $i;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                return false;
            }
        }

        return true;
    }

    private function containsPhrase(string $message, string $phrase): bool
    {
        return Str::contains(' ' . $message . ' ', ' ' . $phrase . ' ');
    }

    private function hasAny(string $message, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $phrase = $this->normalize($phrase);
            if ($phrase !== '' && $this->containsPhrase($message, $phrase)) {
                return true;
            }
        }
        return false;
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

    private function mainMenu(): array
    {
        return [
            ['label' => 'Working Hours', 'message' => 'Working Hours'],
            ['label' => 'Contact Staff', 'message' => 'Contact Staff'],
            ['label' => 'TOR Fees', 'message' => 'How much is a TOR?'],
            ['label' => 'File a Ticket', 'message' => 'I want to file a ticket'],
        ];
    }
}