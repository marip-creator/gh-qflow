<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Station;

class DashboardController extends Controller
{
        public function index()
    {
        $today = now()->toDateString();

        // 1. Total created today
        $totalToday = Ticket::whereDate('created_at', $today)->count();
        
        // 2. Completed/Cancelled TODAY (Filter by updated_at since that's when the status changed)
        $completedToday = Ticket::where('status', 'completed')->whereDate('updated_at', $today)->count();
        $cancelledToday = Ticket::where('status', 'cancelled')->whereDate('updated_at', $today)->count();
        
        // 3. Active Now = Any ticket currently in the system (no date filter)
        $activeNow = Ticket::where(function($query) {
            $query->where('status', 'like', 'waiting_%')
                  ->orWhere('status', 'like', 'at_%')
                  ->orWhere('status', 'like', 'held_%');
        })->count();

        // 4. Station Load
        $stationLoad = [
            'records' => Ticket::where('status', 'waiting_records_intake')->count(),
            'accounting' => Ticket::where('status', 'waiting_accounting')->count(),
            'cashier' => Ticket::where('status', 'waiting_cashier')->count(),
            'release' => Ticket::where('status', 'waiting_release')->count(),
        ];

        return view('admin.dashboard', compact('totalToday', 'completedToday', 'cancelledToday', 'activeNow', 'stationLoad'));
    }
}