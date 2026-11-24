<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        // Only fetch staff, not students/parents
        $staff = User::whereIn('role', ['admin', 'records', 'accounting', 'cashier'])->get();
        $stations = Station::all();
        return view('admin.users', compact('staff', 'stations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
            'role' => 'required|in:admin,records,accounting,cashier',
            'station_id' => 'nullable|exists:stations,id'
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // Laravel hashes this automatically via casts
            'role' => $request->role,
            'station_id' => $request->station_id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Staff account created successfully.');
    }

    public function toggleActive(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', 'User status updated.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate(['password' => 'required|min:8']);
        $user->update(['password' => $request->password]);
        return back()->with('success', 'Password reset successfully.');
    }
}