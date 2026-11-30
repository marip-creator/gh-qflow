<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const STAFF_ROLES = [
        'admin',
        'records',
        'accounting',
        'cashier',
    ];

    private const END_USER_ROLES = [
        'student',
        'parent',
        'alumni',
        'teacher',
    ];

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'staff');

        if (! in_array($tab, ['staff', 'users'], true)) {
            $tab = 'staff';
        }

        $search = trim($request->query('search', ''));
        $role = $request->query('role', '');
        $status = $request->query('status', '');

        $roles = $tab === 'staff'
            ? self::STAFF_ROLES
            : self::END_USER_ROLES;

        $query = User::query()->whereIn('role', $roles);

        // Search by name or email.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role.
        if (in_array($role, $roles, true)) {
            $query->where('role', $role);
        }

        // Filter by account status.
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $accounts = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $staffCount = User::whereIn('role', self::STAFF_ROLES)->count();

        $endUserCount = User::whereIn('role', self::END_USER_ROLES)->count();

        $stations = Station::orderBy('name')->get();

        return view('admin.users', compact(
            'accounts',
            'staffCount',
            'endUserCount',
            'stations',
            'tab',
            'search',
            'role',
            'status'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::STAFF_ROLES)],
            'station_id' => ['nullable', 'exists:stations,id'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'station_id' => $validated['station_id'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.users', ['tab' => 'staff'])
            ->with('success', 'Staff account created successfully.');
    }

    public function toggleActive(User $user)
    {
        // Prevent administrators from deactivating their own account.
        if ($user->id === auth()->id() && $user->is_active) {
            return back()->with(
                'error',
                'You cannot deactivate your own account.'
            );
        }

        // Only staff and beneficiary accounts are manageable here.
        $allowedRoles = array_merge(
            self::STAFF_ROLES,
            self::END_USER_ROLES
        );

        if (! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'This account cannot be managed here.');
        }

        $newStatus = ! $user->is_active;

        $user->update([
            'is_active' => $newStatus,
        ]);

        return back()->with(
            'success',
            $newStatus
                ? 'Account activated successfully.'
                : 'Account deactivated successfully.'
        );
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user->update([
            'password' => $request->password,
        ]);

        return back()->with(
            'success',
            'Password reset successfully.'
        );
    }
}