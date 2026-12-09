<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Ensure authenticated users still have an 'active' account status.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->status !== 'active') {
            $status = Auth::user()->status;
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Your account is ' . $status . '. Please contact the administrator.',
                ], 401);
            }

            return redirect()->route('login')->withErrors([
                'employee_id' => 'Your account is ' . $status . '. Please contact the administrator.',
            ]);
        }

        return $next($request);
    }
}
