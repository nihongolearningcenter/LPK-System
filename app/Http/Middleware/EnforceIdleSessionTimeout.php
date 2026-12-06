<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Automatically log out authenticated users after a configured period of inactivity.
 */
class EnforceIdleSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $timeoutMinutes = (int) config('session.idle_timeout', 30);

        if (Auth::check() && $timeoutMinutes > 0 && $request->hasSession()) {
            $now = time();
            $lastActivity = $request->session()->get('last_activity_at');

            if ($lastActivity !== null && ($now - (int) $lastActivity) >= ($timeoutMinutes * 60)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = "Sesi Anda berakhir otomatis karena tidak ada aktivitas selama {$timeoutMinutes} menit. Silakan login kembali.";

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $message,
                        'redirect' => route('login'),
                    ], 401);
                }

                return redirect()->route('login')->with('status', $message);
            }

            $request->session()->put('last_activity_at', $now);
        }

        return $next($request);
    }
}
