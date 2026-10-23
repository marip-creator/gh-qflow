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

    public function cashier() {
        return view('dashboards.cashier');
    }
}