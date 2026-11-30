<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\ChatbotLog;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        // Total tickets created today
        $totalToday = Ticket::whereDate('created_at', $today)->count();

        // Completed and cancelled tickets today
        $completedToday = Ticket::where('status', 'completed')
            ->whereDate('updated_at', $today)
            ->count();

        $cancelledToday = Ticket::where('status', 'cancelled')
            ->whereDate('updated_at', $today)
            ->count();

        // Tickets currently active in the queue
        $activeNow = Ticket::where(function ($query) {
            $query->where('status', 'like', 'waiting_%')
                ->orWhere('status', 'like', 'at_%')
                ->orWhere('status', 'like', 'held_%');
        })->count();

        // Current waiting workload
        // Release is handled by Records staff at the same counter.
        $stationLoad = [
            'records' => Ticket::where('status', 'waiting_records_intake')->count(),
            'accounting' => Ticket::where('status', 'waiting_accounting')->count(),
            'cashier' => Ticket::where('status', 'waiting_cashier')->count(),
            'release' => Ticket::where('status', 'waiting_release')->count(),
        ];

        // Only questions awaiting administrator review
        $unansweredQuestions = ChatbotLog::where('review_status', 'pending')
            ->latest('created_at')
            ->take(5)
            ->get();

        // Total pending questions, not all unmatched chatbot logs
        $unansweredCount = ChatbotLog::where('review_status', 'pending')
            ->count();

        // Ambiguous requests have their own review workflow and are not included in unanswered totals.
        $ambiguousCount = ChatbotLog::where('review_status', 'ambiguous')->count();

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