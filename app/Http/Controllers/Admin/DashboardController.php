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

        // Total created today
        $totalToday = Ticket::whereDate('created_at', $today)->count();

        // Completed/Cancelled today
        $completedToday = Ticket::where('status', 'completed')
            ->whereDate('updated_at', $today)
            ->count();

        $cancelledToday = Ticket::where('status', 'cancelled')
            ->whereDate('updated_at', $today)
            ->count();

        // Active tickets
        $activeNow = Ticket::where(function ($query) {
            $query->where('status', 'like', 'waiting_%')
                ->orWhere('status', 'like', 'at_%')
                ->orWhere('status', 'like', 'held_%');
        })->count();

        // Station load
        $stationLoad = [
            'records' => Ticket::where('status', 'waiting_records_intake')->count(),
            'accounting' => Ticket::where('status', 'waiting_accounting')->count(),
            'cashier' => Ticket::where('status', 'waiting_cashier')->count(),
            'release' => Ticket::where('status', 'waiting_release')->count(),
        ];

        // Latest unanswered chatbot questions
        $unansweredQuestions = ChatbotLog::whereNull('matched_faq_id')
            ->latest()
            ->take(10)
            ->get();

        $unansweredCount = ChatbotLog::whereNull('matched_faq_id')->count();

        return view('admin.dashboard', compact(
            'totalToday',
            'completedToday',
            'cancelledToday',
            'activeNow',
            'stationLoad',
            'unansweredQuestions',
            'unansweredCount'
        ));
    }
}
