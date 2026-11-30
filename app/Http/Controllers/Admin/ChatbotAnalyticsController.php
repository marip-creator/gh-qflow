<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatbotAnalyticsController extends Controller
{
    /**
     * Display operational analytics for chatbot matching and FAQ quality.
     *
     * The analytics intentionally distinguish FAQ matching from built-in
     * intents (greetings, office information, and ticket guidance).
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:7,30,90,all'],
        ]);

        $period = $filters['period'] ?? '30';
        $endAt = now()->endOfDay();
        $startAt = $period === 'all'
            ? null
            : now()->subDays(((int) $period) - 1)->startOfDay();

        $baseQuery = ChatbotLog::query();
        $this->applyDateRange($baseQuery, $startAt, $endAt);

        $totalInteractions = (clone $baseQuery)->count();

        $faqAnsweredQuery = (clone $baseQuery)->where(function ($query) {
            $query->whereNotNull('matched_faq_id')
                ->orWhere('intent_type', 'faq');
        });
        $faqAnsweredCount = (clone $faqAnsweredQuery)->count();

        // Include closed historical unanswered records through intent_type;
        // review_status=pending also catches older records without classification.
        $unansweredQuery = (clone $baseQuery)->where(function ($query) {
            $query->where('intent_type', 'unanswered')
                ->orWhere('review_status', 'pending');
        });
        $unansweredCount = (clone $unansweredQuery)->count();

        // These are FAQ-related clarification intents only. Broad and office
        // clarification requests are shown in the separate clarification KPI.
        $faqClarificationQuery = (clone $baseQuery)->whereIn('intent_type', [
            'compound_clarification',
            'ambiguous_faq',
        ]);
        $faqClarificationCount = (clone $faqClarificationQuery)->count();

        $clarificationCount = (clone $baseQuery)
            ->whereIn('intent_type', [
                'compound_clarification',
                'ambiguous_faq',
                'broad_clarification',
                'office_contact_clarification',
            ])
            ->count();

        // The open review backlog is a current workload measure, so it is
        // intentionally independent of the selected historical reporting range.
        $pendingReviewCount = ChatbotLog::where('review_status', 'pending')->count();

        // The denominator contains FAQ answers, unanswered requests, and
        // FAQ-topic clarifications. Built-in intents are deliberately excluded.
        $faqEligibleCount = $faqAnsweredCount + $unansweredCount + $faqClarificationCount;
        $faqResolutionRate = $faqEligibleCount > 0
            ? ($faqAnsweredCount / $faqEligibleCount) * 100
            : 0.0;

        $uniqueSessions = (clone $baseQuery)
            ->whereNotNull('session_id')
            ->distinct()
            ->count('session_id');

        $faqMatchStats = (clone $faqAnsweredQuery)
            ->whereNotNull('matched_faq_id')
            ->select('matched_faq_id')
            ->selectRaw('COUNT(*) as match_count')
            // Only intent_type=faq scores are normalized to 0..1 by Phase 1.
            // Ambiguous scores are raw matcher points and must not be compared here.
            ->selectRaw(
                'AVG(CASE WHEN intent_type = ? THEN confidence_score ELSE NULL END) as average_confidence',
                ['faq']
            )
            ->selectRaw(
                'SUM(CASE WHEN intent_type = ? AND confidence_score <= ? THEN 1 ELSE 0 END) as low_confidence_count',
                ['faq', 0.65]
            )
            ->groupBy('matched_faq_id')
            ->get();

        $faqIds = $faqMatchStats->pluck('matched_faq_id')
            ->merge($this->candidateFaqIds($faqClarificationQuery))
            ->unique()
            ->values();

        $faqMap = ChatbotFaq::whereIn('id', $faqIds)->get()->keyBy('id');

        $faqPerformance = $faqMatchStats
            ->map(function ($stat) use ($faqMap) {
                $faq = $faqMap->get($stat->matched_faq_id);

                if (! $faq) {
                    return null;
                }

                return [
                    'faq' => $faq,
                    'match_count' => (int) $stat->match_count,
                    'average_confidence' => $stat->average_confidence !== null
                        ? (float) $stat->average_confidence
                        : null,
                    'low_confidence_count' => (int) ($stat->low_confidence_count ?? 0),
                ];
            })
            ->filter()
            ->values();

        $topMatchedFaqs = $faqPerformance
            ->sortByDesc('match_count')
            ->take(8)
            ->values();

        // Low-confidence FAQ matches are a review signal, not proof that an
        // FAQ is defective. Require at least three matches before flagging it.
        $keywordReviewFaqs = $faqPerformance
            ->filter(fn (array $row) => $row['match_count'] >= 3
                && $row['average_confidence'] !== null
                && $row['average_confidence'] < 0.65)
            ->sortBy('average_confidence')
            ->take(8)
            ->values();

        $confusionPairs = $this->buildConfusionPairs($faqClarificationQuery, $faqMap);
        $unansweredPatterns = $this->buildUnansweredPatterns($unansweredQuery);

        $activeFaqOptions = ChatbotFaq::where('is_active', true)
            ->orderBy('category')
            ->orderBy('question')
            ->get(['id', 'category', 'question']);

        $builtInCount = (clone $baseQuery)
            ->whereIn('intent_type', [
                'greeting',
                'courtesy',
                'help',
                'ticket_request',
                'office_contact',
                'office_hours',
            ])
            ->count();

        return view('admin.chatbot.analytics', compact(
            'period',
            'totalInteractions',
            'faqAnsweredCount',
            'unansweredCount',
            'faqClarificationCount',
            'clarificationCount',
            'pendingReviewCount',
            'faqResolutionRate',
            'faqEligibleCount',
            'uniqueSessions',
            'builtInCount',
            'topMatchedFaqs',
            'keywordReviewFaqs',
            'confusionPairs',
            'unansweredPatterns',
            'activeFaqOptions'
        ));
    }

    private function applyDateRange(Builder $query, $startAt, $endAt): void
    {
        if ($startAt !== null) {
            $query->whereBetween('created_at', [$startAt, $endAt]);
        }
    }

    /**
     * Return all FAQ IDs stored in candidate_faq_ids within the selected range.
     */
    private function candidateFaqIds(Builder $query): array
    {
        $ids = [];

        (clone $query)
            ->select(['id', 'candidate_faq_ids'])
            ->chunkById(500, function ($logs) use (&$ids) {
                foreach ($logs as $log) {
                    $candidateIds = $log->candidate_faq_ids;

                    if (is_string($candidateIds)) {
                        $candidateIds = json_decode($candidateIds, true);
                    }

                    foreach (is_array($candidateIds) ? $candidateIds : [] as $candidateId) {
                        if (is_numeric($candidateId)) {
                            $ids[] = (int) $candidateId;
                        }
                    }
                }
            });

        return array_values(array_unique($ids));
    }

    /**
     * Aggregate FAQ pairs that repeatedly appear together in clarifications.
     */
    private function buildConfusionPairs(Builder $query, $faqMap)
    {
        $counts = [];

        (clone $query)
            ->select(['id', 'candidate_faq_ids'])
            ->chunkById(500, function ($logs) use (&$counts) {
                foreach ($logs as $log) {
                    $candidateIds = $log->candidate_faq_ids;

                    if (is_string($candidateIds)) {
                        $candidateIds = json_decode($candidateIds, true);
                    }

                    $candidateIds = collect(is_array($candidateIds) ? $candidateIds : [])
                        ->filter(fn ($id) => is_numeric($id))
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();

                    for ($i = 0; $i < count($candidateIds); $i++) {
                        for ($j = $i + 1; $j < count($candidateIds); $j++) {
                            $key = $candidateIds[$i] . ':' . $candidateIds[$j];
                            $counts[$key] = ($counts[$key] ?? 0) + 1;
                        }
                    }
                }
            });

        return collect($counts)
            ->map(function ($count, $key) use ($faqMap) {
                [$firstId, $secondId] = array_map('intval', explode(':', $key));
                $firstFaq = $faqMap->get($firstId);
                $secondFaq = $faqMap->get($secondId);

                if (! $firstFaq || ! $secondFaq) {
                    return null;
                }

                return [
                    'first' => $firstFaq,
                    'second' => $secondFaq,
                    'count' => $count,
                ];
            })
            ->filter()
            ->sortByDesc('count')
            ->take(8)
            ->values();
    }

    /**
     * Group unanswered requests by case- and punctuation-normalized wording.
     * This is exact phrasing normalization, not semantic clustering.
     */
    private function buildUnansweredPatterns(Builder $query)
    {
        $groups = [];

        (clone $query)
            ->select(['id', 'user_message', 'created_at'])
            ->chunkById(500, function ($logs) use (&$groups) {
                foreach ($logs as $log) {
                    $message = trim((string) $log->user_message);
                    $key = $this->normalizeForGrouping($message);

                    if ($key === '') {
                        continue;
                    }

                    if (! isset($groups[$key])) {
                        $groups[$key] = [
                            'message' => $message,
                            'count' => 0,
                            'latest_at' => $log->created_at,
                        ];
                    }

                    $groups[$key]['count']++;

                    if ($log->created_at && (
                        ! $groups[$key]['latest_at']
                        || $log->created_at->gt($groups[$key]['latest_at'])
                    )) {
                        $groups[$key]['latest_at'] = $log->created_at;
                        $groups[$key]['message'] = $message;
                    }
                }
            });

        return collect($groups)
            ->sort(function ($a, $b) {
                return ($b['count'] <=> $a['count'])
                    ?: (($b['latest_at']?->timestamp ?? 0) <=> ($a['latest_at']?->timestamp ?? 0));
            })
            ->take(10)
            ->values();
    }

    private function normalizeForGrouping(string $message): string
    {
        $message = Str::lower($message);
        $message = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $message) ?? $message;
        $message = preg_replace('/\s+/u', ' ', $message) ?? $message;

        return trim($message);
    }
}