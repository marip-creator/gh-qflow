<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function student() {
        return view('dashboards.student');
    }

    public function records() {
        return view('dashboards.records');
    }

    public function accounting() {
        return view('dashboards.accounting');
    }

    public function cashier()
{
    $queue = \App\Models\Ticket::where('status', 'waiting_cashier')->get();
    
    return view('dashboards.cashier', compact('queue'));
}
}