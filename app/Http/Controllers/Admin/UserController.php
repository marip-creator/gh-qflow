<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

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

    private const ROLE_STATION_MAP = [
        'records' => 'Records',
        'accounting' => 'Accounting',
        'cashier' => 'Cashier',
    ];

    private const ALL_ROLES = [
        'admin', 'records', 'accounting', 'cashier',
        'student', 'parent', 'alumni', 'teacher',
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
            // Every operational staff role must be assigned to its own station.
            // Administrators are not station operators and must have no station.
            'station_id' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), ['records', 'accounting', 'cashier'], true)),
                'nullable',
                'integer',
                'exists:stations,id',
            ],
        ]);

        $requiredStationName = match ($validated['role']) {
            'records' => 'Records',
            'accounting' => 'Accounting',
            'cashier' => 'Cashier',
            'admin' => null,
        };

        if ($requiredStationName !== null) {
            $station = Station::query()->find($validated['station_id'] ?? null);

            if (! $station || $station->name !== $requiredStationName || ! $station->is_active) {
                return back()
                    ->withErrors(['station_id' => "Select an active {$requiredStationName} station for this staff role."])
                    ->withInput();
            }
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'station_id' => $requiredStationName === null ? null : $validated['station_id'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.users', ['tab' => 'staff'])
            ->with('success', 'Staff account created successfully.');
    }


    /**
     * Update an account role while preserving account status and protecting
     * accounts that still own an in-progress ticket.
     */
    public function updateRole(Request $request, User $user)
    {
        // Never allow an administrator to change their own role. This avoids
        // accidentally removing the permissions needed to finish the session.
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot change your own account role.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(self::ALL_ROLES)],
            'station_id' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), array_keys(self::ROLE_STATION_MAP), true)),
                'nullable',
                'integer',
                'exists:stations,id',
            ],
        ]);

        $requiredStationName = self::ROLE_STATION_MAP[$validated['role']] ?? null;
        $stationId = null;

        if ($requiredStationName !== null) {
            $station = Station::query()->find($validated['station_id'] ?? null);

            if (! $station || $station->name !== $requiredStationName || ! $station->is_active) {
                return back()
                    ->withErrors(['station_id' => "Select an active {$requiredStationName} station for this role."])
                    ->withInput();
            }

            $stationId = $station->id;
        }

        return DB::transaction(function () use ($user, $validated, $stationId) {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);

            // Do not change permissions while this account has an unfinished
            // transaction. Completed/cancelled tickets remain unaffected.
            $hasActiveOwnedTickets = $account->tickets()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->exists();

            // Also protect staff who have already acted on a ticket that is
            // still in progress, even though that ticket belongs to a requester.
            $hasActiveWorkedTickets = $account->ticketLogs()
                ->whereHas('ticket', function ($query) {
                    $query->whereNotIn('status', ['completed', 'cancelled']);
                })
                ->exists();

            if ($hasActiveOwnedTickets || $hasActiveWorkedTickets) {
                return back()
                    ->with('error', 'This account has an active ticket. Complete or cancel its ticket before changing the role.');
            }

            // Only role and station are changed. In particular, is_active is
            // intentionally preserved for deactivated accounts.
            $account->update([
                'role' => $validated['role'],
                'station_id' => $stationId,
            ]);

            return redirect()
                ->route('admin.users', ['tab' => in_array($validated['role'], self::STAFF_ROLES, true) ? 'staff' : 'users'])
                ->with('success', 'Account role updated successfully.');
        });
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