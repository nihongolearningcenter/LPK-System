<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')
                ->with('error', 'Login Google belum dikonfigurasi (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET kosong).');
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')
                ->with('error', 'Login Google belum dikonfigurasi.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            logger()->warning('Google Socialite login failed: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Login dengan Google gagal atau dibatalkan. Silakan coba lagi.');
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));
        if ($email === '') {
            return redirect()->route('login')
                ->with('error', 'Akun Google Anda tidak menyediakan alamat email.');
        }

        $googleId = (string) $googleUser->getId();
        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $isNewUser = false;

        if (! $user) {
            $isNewUser = true;
            $user = User::create([
                'name'                => $googleUser->getName() ?: Str::before($email, '@'),
                'email'               => $email,
                'google_id'           => $googleId,
                'avatar'              => $googleUser->getAvatar(),
                'email_verified_at'   => now(),
                'password'            => Hash::make(Str::random(32)),
                'role'                => 'student',
                'is_active'           => true,
                'requires_enrollment' => true,
            ]);
        } else {
            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (! $user->avatar && $googleUser->getAvatar()) {
                $updates['avatar'] = $googleUser->getAvatar();
            }
            if (! empty($updates)) {
                $user->update($updates);
            }
        }

        if (! $user->is_active) {
            return redirect()->route('login')
                ->with('error', 'Akun Anda belum aktif atau sedang menunggu verifikasi oleh Admin.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());

        if ($isNewUser || $user->needsEnrollmentOnboarding()) {
            return redirect()->route('enrollment.create')
                ->with('success', 'Berhasil masuk dengan Google! Silakan lengkapi formulir pendaftaran program di bawah ini untuk menyelesaikan pendaftaran Anda.');
        }

        return redirect()->route('dashboard');
    }
}
