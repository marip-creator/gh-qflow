<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function student(): View
    {
        return view('dashboards.student');
    }

    public function records(): View
    {
        $intakeQueue = Ticket::with('user')
            ->where('status', 'waiting_records_intake')
            ->orderBy('created_at')
            ->get();

        $releaseQueue = Ticket::with('user')
            ->where('status', 'waiting_release')
            ->orderBy('updated_at')
            ->get();

        $heldIntake = Ticket::with('user')
            ->where('status', 'held_records_intake')
            ->orderBy('updated_at')
            ->get();

        $heldRelease = Ticket::with('user')
            ->where('status', 'held_release')
            ->orderBy('updated_at')
            ->get();

        // Multiple Records windows can serve tickets simultaneously.
        // Intake and Release share the same physical pool of ten windows.
        $servingIntake = Ticket::with('user')
            ->where('status', 'at_records_intake')
            ->orderBy('window_id')
            ->get()
            ->keyBy('window_id');

        $servingRelease = Ticket::with('user')
            ->where('status', 'at_release')
            ->orderBy('window_id')
            ->get()
            ->keyBy('window_id');

        return view('dashboards.records', compact(
            'intakeQueue',
            'releaseQueue',
            'heldIntake',
            'heldRelease',
            'servingIntake',
            'servingRelease'
        ));
    }

    public function accounting(): View
    {
        $queue = Ticket::with('user')
            ->where('status', 'waiting_accounting')
            ->orderBy('updated_at')
            ->get();

        $heldAccounting = Ticket::with('user')
            ->where('status', 'held_accounting')
            ->orderBy('updated_at')
            ->get();

        $servingAccounting = Ticket::with('user')
            ->where('status', 'at_accounting')
            ->orderBy('window_id')
            ->get()
            ->keyBy('window_id');

        return view('dashboards.accounting', compact(
            'queue',
            'heldAccounting',
            'servingAccounting'
        ));
    }

    public function cashier(): View
    {
        $queue = Ticket::with('user')
            ->where('status', 'waiting_cashier')
            ->orderBy('updated_at')
            ->get();

        $heldCashier = Ticket::with('user')
            ->where('status', 'held_cashier')
            ->orderBy('updated_at')
            ->get();

        $servingCashier = Ticket::with('user')
            ->where('status', 'at_cashier')
            ->orderBy('window_id')
            ->get()
            ->keyBy('window_id');

        return view('dashboards.cashier', compact(
            'queue',
            'heldCashier',
            'servingCashier'
        ));
    }
}