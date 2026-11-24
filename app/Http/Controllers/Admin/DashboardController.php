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

        // 1. Summary Stats
        $totalToday = Ticket::whereDate('created_at', $today)->count();
        $completedToday = Ticket::whereDate('created_at', $today)->where('status', 'completed')->count();
        $cancelledToday = Ticket::whereDate('created_at', $today)->where('status', 'cancelled')->count();
        
        // Active Now = Any ticket currently waiting or being served
        $activeNow = Ticket::where(function($query) {
            $query->where('status', 'like', 'waiting_%')
                  ->orWhere('status', 'like', 'at_%')
                  ->orWhere('status', 'like', 'held_%');
        })->count();

        // 2. Station Load (Waiting counts per station)
        $stationLoad = [
            'records' => Ticket::where('status', 'waiting_records_intake')->count(),
            'accounting' => Ticket::where('status', 'waiting_accounting')->count(),
            'cashier' => Ticket::where('status', 'waiting_cashier')->count(),
            'release' => Ticket::where('status', 'waiting_release')->count(),
        ];

        return view('admin.dashboard', compact('totalToday', 'completedToday', 'cancelledToday', 'activeNow', 'stationLoad'));
    }
}