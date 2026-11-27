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
    private const MINIMUM_FAQ_SCORE = 4;
    private const MINIMUM_SCORE_DIFFERENCE = 2;

    private const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'you', 'your',
        'what', 'when', 'where', 'how', 'does',
        'do', 'can', 'is', 'a', 'an', 'of', 'to',
        'in', 'on', 'my', 'me', 'i', 'it', 'be',
        'with', 'this', 'that', 'please', 'much',
        'long',
    ];

    public function ask(string $message): array
    {
        $clean = $this->normalize($message);
        $role = Auth::user()?->role;

        $matchedFaqId = null;
        $matched = false;
        $needsReview = false;
        $actions = [];
        $quickReplies = $this->mainMenu();

        // 1. Office information and guided menus
        $officeRequest = $this->officeIntent($clean);

        if ($officeRequest !== null) {
            $reply = $officeRequest['reply'];
            $quickReplies = $officeRequest['quick_replies'];
            $matched = true;

        // 2. Greetings
        } elseif ($this->matchesAny($clean, [
            'hello', 'hi', 'hey',
            'good morning', 'good afternoon', 'good evening',
        ])) {
            $reply = 'Hello! I am the QFlow Assistant. '
                . 'I can help with FAQs, working hours, '
                . 'contact information, and ticket requests. '
                . 'How may I assist you?';
            $matched = true;

        // 3. Courtesy messages
        } elseif ($this->matchesAny($clean, [
            'thank you', 'thanks', 'salamat',
        ])) {
            $reply = 'You are welcome! Please let me know '
                . 'if you need further assistance.';
            $matched = true;

        // 4. Help menu
        } elseif ($this->matchesAny($clean, [
            'help', 'what can you do', 'topics', 'options',
            'main menu',
        ])) {
            $reply = 'I can help you find information about '
                . 'school services, office schedules, contact '
                . 'numbers, and QFlow ticket requests. '
                . 'Please select an option below.';
            $matched = true;

        // 5. Ticket creation
        } elseif ($this->isTicketRequest($clean)) {
            $matched = true;

            if (in_array($role, [
                'student', 'parent', 'alumni', 'teacher',
            ], true)) {
                $reply = 'To request a service, open the ticket '
                    . 'form, select your service, and submit '
                    . 'the required information.';

                $actions[] = [
                    'label' => 'Open Ticket Form',
                    'url' => route('tickets.create'),
                ];

            } elseif (! Auth::check()) {
                $reply = 'Please sign in with an eligible '
                    . 'account to submit a service request.';

                $actions[] = [
                    'label' => 'Sign In',
                    'url' => route('login'),
                ];

            } else {
                $reply = 'Ticket requests are available to '
                    . 'student, parent, alumni, and teacher '
                    . 'accounts. Staff may use their assigned '
                    . 'dashboards to manage transactions.';
            }

        // 6. Database FAQ matching
        } else {
            [$bestFaq, $bestScore, $secondScore] =
                $this->findBestFaq($clean);

            $difference = $bestScore - $secondScore;

            if (
                $bestFaq !== null
                && $bestScore >= self::MINIMUM_FAQ_SCORE
                && $difference >= self::MINIMUM_SCORE_DIFFERENCE
            ) {
                $reply = $bestFaq->answer;
                $matchedFaqId = $bestFaq->id;
                $matched = true;

            } else {
                $needsReview = true;

                if (
                    $bestFaq !== null
                    && $bestScore >= self::MINIMUM_FAQ_SCORE
                ) {
                    $reply = 'I found related information, '
                        . 'but I could not confidently identify '
                        . 'the correct answer. Please provide '
                        . 'more details or choose an assistance option.';
                } else {
                    $reply = 'Thank you for your inquiry. '
                        . 'I could not find a verified answer '
                        . 'in the current QFlow FAQ. '
                        . 'You may rephrase your question '
                        . 'or select an assistance option below.';
                }

                if (in_array($role, [
                    'student', 'parent', 'alumni', 'teacher',
                ], true)) {
                    $actions[] = [
                        'label' => 'File a Ticket',
                        'url' => route('tickets.create'),
                    ];
                } elseif (! Auth::check()) {
                    $actions[] = [
                        'label' => 'Sign In to File a Ticket',
                        'url' => route('login'),
                    ];
                }
            }
        }

        ChatbotLog::create([
            'session_id' => Session::getId(),
            'user_message' => $message,
            'matched_faq_id' => $matchedFaqId,
            'bot_response' => $reply,
            'review_status' => $needsReview ? 'pending' : null,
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
        // Contact selection
        if ($this->matchesAny($message, [
            'contact records', 'contact registrar',
            'records contact number', 'registrar number',
        ])) {
            return [
                'reply' => OfficeDirectory::contact('records'),
                'quick_replies' => OfficeDirectory::menu(),
            ];
        }

        if ($this->matchesAny($message, [
            'contact cashier', 'cashier contact number',
            'cashier phone number',
        ])) {
            return [
                'reply' => OfficeDirectory::contact('cashier'),
                'quick_replies' => OfficeDirectory::menu(),
            ];
        }

        if ($this->matchesAny($message, [
            'contact accounting',
            'accounting contact number',
            'student accounting contact',
        ])) {
            return [
                'reply' => OfficeDirectory::contact('accounting'),
                'quick_replies' => OfficeDirectory::menu(),
            ];
        }

        // Working hours by station
        foreach (['records', 'cashier', 'accounting'] as $office) {
            if ($this->matchesAny($message, [
                $office . ' working hours',
                $office . ' office hours',
                $office . ' schedule',
            ])) {
                return [
                    'reply' => OfficeDirectory::hours($office),
                    'quick_replies' => OfficeDirectory::hoursMenu(),
                ];
            }
        }

        // Contact menu
        if ($this->matchesAny($message, [
            'contact staff',
            'contact information',
            'contact numbers',
            'phone numbers',
            'contact offices',
        ])) {
            return [
                'reply' => 'Which office would you like to contact? '
                    . 'Please select a station below.',
                'quick_replies' => OfficeDirectory::menu(),
            ];
        }

        // Working hours menu
        if ($this->matchesAny($message, [
            'working hours',
            'office hours',
            'office schedule',
            'operating hours',
            'see office hours',
        ])) {
            return [
                'reply' => OfficeDirectory::hours()
                    . "\n\nSelect a station for its schedule.",
                'quick_replies' => OfficeDirectory::hoursMenu(),
            ];
        }

        return null;
    }

    private function isTicketRequest(string $message): bool
    {
        return $this->matchesAny($message, [
            'file a ticket',
            'create a ticket',
            'make a ticket',
            'submit a request',
            'request a document',
            'get a ticket',
            'join the queue',
            'i want to file a ticket',
            'i need to file a ticket',
            'i want to create a ticket',
            'i need to create a ticket',
            'i want to submit a request',
            'i want to request a document',
            'i want to join the queue',
        ]);
    }

    private function findBestFaq(string $message): array
    {
        $ranked = [];
        $messageWords = $this->meaningfulWords($message);

        foreach (
            ChatbotFaq::query()->where('is_active', true)->get()
            as $faq
        ) {
            $score = 0;
            $question = $this->normalize((string) $faq->question);

            if ($message === $question) {
                $score += 10;
            }

            $keywords = array_unique(array_filter(array_map(
                fn ($word) => $this->normalize($word),
                explode(',', (string) $faq->keywords)
            )));

            foreach ($keywords as $keyword) {
                if ($this->containsPhrase($message, $keyword)) {
                    $score += 4;
                }
            }

            foreach (
                array_unique($this->meaningfulWords($question))
                as $word
            ) {
                if (in_array($word, $messageWords, true)) {
                    $score++;
                }
            }

            if ($score > 0) {
                $ranked[] = [
                    'faq' => $faq,
                    'score' => $score,
                ];
            }
        }

        usort(
            $ranked,
            fn ($a, $b) => $b['score'] <=> $a['score']
        );

        return [
            $ranked[0]['faq'] ?? null,
            $ranked[0]['score'] ?? 0,
            $ranked[1]['score'] ?? 0,
        ];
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

    private function normalize(string $value): string
    {
        $value = Str::lower(Str::ascii(trim($value)));
        $value = preg_replace('/[^a-z0-9\s]/', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function containsPhrase(
        string $message,
        string $phrase
    ): bool {
        return Str::contains(
            ' ' . $message . ' ',
            ' ' . $phrase . ' '
        );
    }

    private function matchesAny(
        string $message,
        array $phrases
    ): bool {
        foreach ($phrases as $phrase) {
            $phrase = $this->normalize($phrase);

            if (
                $message === $phrase
                || Str::startsWith($message, $phrase . ' ')
            ) {
                return true;
            }
        }

        return false;
    }

    private function mainMenu(): array
    {
        return [
            [
                'label' => 'Working Hours',
                'message' => 'Working Hours',
            ],
            [
                'label' => 'Contact Staff',
                'message' => 'Contact Staff',
            ],
            [
                'label' => 'TOR Fees',
                'message' => 'How much is a TOR?',
            ],
            [
                'label' => 'File a Ticket',
                'message' => 'I want to file a ticket',
            ],
        ];
    }
}