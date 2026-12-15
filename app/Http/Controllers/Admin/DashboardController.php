<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotLog;
use App\Models\Ticket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todayStart = now()->startOfDay();
        $tomorrowStart = $todayStart->copy()->addDay();

        $activeStatuses = [
            'waiting_records_intake', 'at_records_intake', 'held_records_intake',
            'waiting_accounting', 'at_accounting', 'held_accounting',
            'waiting_cashier', 'at_cashier', 'held_cashier',
            'waiting_release', 'at_release', 'held_release',
        ];

        $activePlaceholders = implode(',', array_fill(0, count($activeStatuses), '?'));

        // Calculate all ticket KPIs in one aggregate query. Date ranges are
        // used instead of whereDate() so the database can use timestamp indexes.
        $ticketStats = Ticket::query()
            ->selectRaw(
                'SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS total_today',
                [$todayStart, $tomorrowStart]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? AND updated_at >= ? AND updated_at < ? THEN 1 ELSE 0 END) AS completed_today',
                ['completed', $todayStart, $tomorrowStart]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? AND updated_at >= ? AND updated_at < ? THEN 1 ELSE 0 END) AS cancelled_today',
                ['cancelled', $todayStart, $tomorrowStart]
            )
            ->selectRaw(
                "SUM(CASE WHEN status IN ({$activePlaceholders}) THEN 1 ELSE 0 END) AS active_now",
                $activeStatuses
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS records_waiting',
                ['waiting_records_intake']
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS accounting_waiting',
                ['waiting_accounting']
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cashier_waiting',
                ['waiting_cashier']
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS release_waiting',
                ['waiting_release']
            )
            ->first();

        $totalToday = (int) ($ticketStats->total_today ?? 0);
        $completedToday = (int) ($ticketStats->completed_today ?? 0);
        $cancelledToday = (int) ($ticketStats->cancelled_today ?? 0);
        $activeNow = (int) ($ticketStats->active_now ?? 0);

        $stationLoad = [
            'records' => (int) ($ticketStats->records_waiting ?? 0),
            'accounting' => (int) ($ticketStats->accounting_waiting ?? 0),
            'cashier' => (int) ($ticketStats->cashier_waiting ?? 0),
            'release' => (int) ($ticketStats->release_waiting ?? 0),
        ];

        // The latest pending questions and both review-status totals require
        // two reads instead of three separate reads for the counts/list.
        $unansweredQuestions = ChatbotLog::where('review_status', 'pending')
            ->latest('created_at')
            ->take(5)
            ->get();

        $chatbotCounts = ChatbotLog::query()
            ->select('review_status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->whereIn('review_status', ['pending', 'ambiguous'])
            ->groupBy('review_status')
            ->pluck('aggregate', 'review_status');

        $unansweredCount = (int) $chatbotCounts->get('pending', 0);
        $ambiguousCount = (int) $chatbotCounts->get('ambiguous', 0);

        return view('admin.dashboard', compact(
            'totalToday',
            'completedToday',
            'cancelledToday',
            'activeNow',
            'stationLoad',
            'unansweredQuestions',
            'unansweredCount',
            'ambiguousCount'
        ));
    }
}