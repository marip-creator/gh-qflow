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
        
        // Add these two lines:
        $heldIntake = Ticket::where('status', 'held_records_intake')->get();
        $heldRelease = Ticket::where('status', 'held_release')->get();

        return view('dashboards.records', compact('intakeQueue', 'releaseQueue', 'heldIntake', 'heldRelease'));
    }

    public function accounting() {
        // Fetch the accounting queue
        $queue = Ticket::where('status', 'waiting_accounting')->orderBy('updated_at')->get();
        $heldAccounting = Ticket::where('status', 'held_accounting')->get();
        
        return view('dashboards.accounting', compact('queue', 'heldAccounting'));
    }

    public function cashier() {
        $queue = Ticket::where('status', 'waiting_cashier')->get();
        $heldCashier = Ticket::where('status', 'held_cashier')->get();
        
        return view('dashboards.cashier', compact('queue', 'heldCashier'));
    }
}