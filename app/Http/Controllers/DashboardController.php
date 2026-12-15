<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function student(): View
    {
        return view('dashboards.student');
    }

    public function records(): View
    {
        // Load the current Records workload in one query, eager-loading users
        // once, then partition and sort the collections for the existing view.
        $ticketsByStatus = Ticket::with('user')
            ->whereIn('status', [
                'waiting_records_intake',
                'waiting_release',
                'held_records_intake',
                'held_release',
                'at_records_intake',
                'at_release',
            ])
            ->get()
            ->groupBy('status');

        $intakeQueue = $this->sortedStatus($ticketsByStatus, 'waiting_records_intake', 'created_at');
        $releaseQueue = $this->sortedStatus($ticketsByStatus, 'waiting_release', 'updated_at');
        $heldIntake = $this->sortedStatus($ticketsByStatus, 'held_records_intake', 'updated_at');
        $heldRelease = $this->sortedStatus($ticketsByStatus, 'held_release', 'updated_at');

        // Intake and Release share the same physical pool of ten windows.
        $servingIntake = $this->sortedStatus($ticketsByStatus, 'at_records_intake', 'window_id')
            ->keyBy('window_id');
        $servingRelease = $this->sortedStatus($ticketsByStatus, 'at_release', 'window_id')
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
        $ticketsByStatus = Ticket::with('user')
            ->whereIn('status', [
                'waiting_accounting',
                'held_accounting',
                'at_accounting',
            ])
            ->get()
            ->groupBy('status');

        $queue = $this->sortedStatus($ticketsByStatus, 'waiting_accounting', 'updated_at');
        $heldAccounting = $this->sortedStatus($ticketsByStatus, 'held_accounting', 'updated_at');
        $servingAccounting = $this->sortedStatus($ticketsByStatus, 'at_accounting', 'window_id')
            ->keyBy('window_id');

        return view('dashboards.accounting', compact(
            'queue',
            'heldAccounting',
            'servingAccounting'
        ));
    }

    public function cashier(): View
    {
        $ticketsByStatus = Ticket::with('user')
            ->whereIn('status', [
                'waiting_cashier',
                'held_cashier',
                'at_cashier',
            ])
            ->get()
            ->groupBy('status');

        $queue = $this->sortedStatus($ticketsByStatus, 'waiting_cashier', 'updated_at');
        $heldCashier = $this->sortedStatus($ticketsByStatus, 'held_cashier', 'updated_at');
        $servingCashier = $this->sortedStatus($ticketsByStatus, 'at_cashier', 'window_id')
            ->keyBy('window_id');

        return view('dashboards.cashier', compact(
            'queue',
            'heldCashier',
            'servingCashier'
        ));
    }

    /**
     * Return one status group in the same ordering used by each dashboard list.
     */
    private function sortedStatus(Collection $ticketsByStatus, string $status, string $orderBy): Collection
    {
        return ($ticketsByStatus->get($status) ?? collect())
            ->sortBy($orderBy)
            ->values();
    }
}