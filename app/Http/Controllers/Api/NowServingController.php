<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;

class NowServingController extends Controller
{
    public function index()
    {
        $records = Ticket::where('status', 'at_records_intake')->first();
        $accounting = Ticket::where('status', 'at_accounting')->first();
        $cashier = Ticket::where('status', 'at_cashier')->first();
        $release = Ticket::where('status', 'at_release')->first();

        return response()->json([
            'records' => $records ? $records->display_number : null,
            'accounting' => $accounting ? $accounting->display_number : null,
            'cashier' => $cashier ? $cashier->display_number : null,
            'release' => $release ? $release->display_number : null,
            'windows' => [
                'records' => $records ? $records->window_id : null,
                'accounting' => $accounting ? $accounting->window_id : null,
                'cashier' => $cashier ? $cashier->window_id : null,
            ]
        ]);
    }
}