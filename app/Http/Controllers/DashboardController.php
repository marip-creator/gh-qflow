<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ticket; // Add this import

class DashboardController extends Controller
{
    public function student() {
        return view('dashboards.student');
    }

    public function records() {
        // Fetch the queues and pass them to the view
        $intakeQueue = Ticket::where('status', 'waiting_records_intake')->orderBy('created_at')->get();
        $releaseQueue = Ticket::where('status', 'waiting_release')->orderBy('updated_at')->get();
        
        return view('dashboards.records', compact('intakeQueue', 'releaseQueue'));
    }

    public function accounting() {
        // Fetch the accounting queue
        $queue = Ticket::where('status', 'waiting_accounting')->orderBy('updated_at')->get();
        
        return view('dashboards.accounting', compact('queue'));
    }

    public function cashier() {
        $queue = Ticket::where('status', 'waiting_cashier')->get();
        
        return view('dashboards.cashier', compact('queue'));
    }
}