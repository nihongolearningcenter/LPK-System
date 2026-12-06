<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Require newly onboarded students (e.g. first-time Google logins) to submit
 * the enrollment form before accessing student dashboard or profile areas.
 */
class EnsureEnrollmentCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user &&
            $user->needsEnrollmentOnboarding() &&
            ! $request->routeIs('enrollment.*', 'logout', 'session.keepAlive')
        ) {
            return redirect()->route('enrollment.create')
                ->with('warning', 'Anda wajib melengkapi formulir pendaftaran program terlebih dahulu sebelum mengakses dashboard.');
        }

        return $next($request);
    }
}
