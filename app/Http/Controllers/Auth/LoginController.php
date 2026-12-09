<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string',
            'password' => 'required|string',
        ]);

        $identifier = trim($request->employee_id);

        // Check if user exists by employee_id (case-insensitive) or email
        $user = User::where('employee_id', $identifier)
            ->orWhere('employee_id', strtoupper($identifier))
            ->orWhere('email', $identifier)
            ->first();

        if (!$user) {
            if (function_exists('activity')) {
                activity('auth')
                    ->withProperties(['login_identifier' => $identifier, 'ip' => $request->ip()])
                    ->log("Failed login attempt: Identifier '{$identifier}' not found.");
            }

            throw ValidationException::withMessages([
                'employee_id' => ['Invalid Employee ID or password.'],
            ]);
        }

        if ($user->status !== 'active') {
            if (function_exists('activity')) {
                activity('auth')
                    ->performedOn($user)
                    ->withProperties(['employee_id' => $user->employee_id, 'status' => $user->status, 'ip' => $request->ip()])
                    ->log("Blocked login attempt for inactive user {$user->employee_id} (Status: {$user->status}).");
            }

            throw ValidationException::withMessages([
                'employee_id' => ['Your account is ' . $user->status . '. Please contact the administrator.'],
            ]);
        }

        if ($user->isCollectionCentreUser() && (!$user->collectionCentre || !$user->collectionCentre->is_active)) {
            throw ValidationException::withMessages(['employee_id' => ['Your assigned collection centre is inactive.']]);
        }

        $credentials = [
            'employee_id' => $user->employee_id,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            // Log login time & IP
            $user->update([
                'last_login_at' => now(),
            ]);

            if (function_exists('activity')) {
                activity('auth')
                    ->performedOn($user)
                    ->causedBy($user)
                    ->withProperties(['employee_id' => $user->employee_id, 'ip' => $request->ip()])
                    ->log("User {$user->employee_id} logged in successfully.");
            }

            return redirect()->intended(route('dashboard'));
        }

        if (function_exists('activity')) {
            activity('auth')
                ->performedOn($user)
                ->withProperties(['employee_id' => $user->employee_id, 'ip' => $request->ip()])
                ->log("Failed login attempt: Incorrect password for user {$user->employee_id}.");
        }

        throw ValidationException::withMessages([
            'employee_id' => ['Invalid Employee ID or password.'],
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
