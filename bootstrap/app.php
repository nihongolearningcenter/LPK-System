<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse proxies (Railway, Cloudflare, Nginx) so HTTPS & client IP are detected accurately
        $middleware->trustProxies(at: '*');

        // Middleware alias untuk role-based access
        $middleware->alias([
            'role'                 => \App\Http\Middleware\EnsureRole::class,
            'admin'                => \App\Http\Middleware\EnsureAdmin::class,
            'instructor'           => \App\Http\Middleware\EnsureInstructor::class,
            'student'              => \App\Http\Middleware\EnsureStudent::class,
            'student.active'       => \App\Http\Middleware\EnsureStudentActive::class,
            'enrollment.completed' => \App\Http\Middleware\EnsureEnrollmentCompleted::class,
        ]);

        // Append global session idle timeout and performance middleware to the web stack
        $middleware->web(append: [
            \App\Http\Middleware\EnforceIdleSessionTimeout::class,
            \App\Http\Middleware\CompressResponse::class,
            \App\Http\Middleware\SetCacheHeaders::class,
        ]);

        // Redirect setelah login berdasarkan role
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();
            if ($user) {
                return match($user->role) {
                    'admin'      => route('admin.dashboard'),
                    'instructor' => route('instructor.dashboard'),
                    'student'    => route('student.dashboard'),
                    default      => '/',
                };
            }
            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Sesi halaman kedaluwarsa. Silakan muat ulang halaman.',
                    ], 419);
                }

                if ($request->is('logout') || !$request->user()) {
                    return redirect()->route('login')
                        ->with('status', 'Sesi halaman telah kedaluwarsa karena tidak digunakan. Silakan login kembali.');
                }

                return redirect()->back()
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', 'Sesi formulir telah kedaluwarsa. Silakan ulangi kembali.');
            }

            return $response;
        });
    })->create();
