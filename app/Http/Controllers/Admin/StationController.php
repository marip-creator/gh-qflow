<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function index()
    {
        $stations = Station::all();
        return view('admin.stations', compact('stations'));
    }

    public function toggle(Station $station)
    {
        $station->update(['is_active' => !$station->is_active]);
        return back()->with('success', 'Station status updated.');
    }
}