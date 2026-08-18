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

        $employeeId = trim($request->employee_id);

        // Check if employee exists and is active (supporting case-insensitive ID matching)
        $user = User::where('employee_id', $employeeId)
            ->orWhere('employee_id', strtoupper($employeeId))
            ->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'employee_id' => ['The provided Employee ID does not exist in our records.'],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'employee_id' => ['Your account has been ' . $user->status . '. Please contact administration.'],
            ]);
        }

        $credentials = [
            'employee_id' => $user->employee_id,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            // Log login time
            $user->update([
                'last_login_at' => now(),
            ]);

            return redirect()->intended(route('dashboard'));
        }

        throw ValidationException::withMessages([
            'employee_id' => [trans('auth.failed')],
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
