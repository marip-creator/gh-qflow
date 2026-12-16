<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming public registration request.
     *
     * Public users may register as student, parent, or alumni. Teacher accounts
     * must be provisioned separately by an administrator because teacher role
     * has additional privileges in the ticket/payment workflow.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            // Keep the Student default for older clients that omit the role,
            // but reject every role outside the public self-registration list.
            'role' => [
                'sometimes',
                'required',
                Rule::in(['student', 'parent', 'alumni']),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'contact_number' => $validated['contact_number'] ?? null,
            'email' => $validated['email'],
            // User::$casts hashes password values automatically.
            'password' => $validated['password'],
            'role' => $validated['role'] ?? 'student',
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('home');
    }
}