<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class HomeController extends Controller
{
    public function index()
    {
        $programs = Cache::remember('home.programs', 600, function () {
            return Program::where('is_active', true)
                ->orderBy('sort_order')
                ->limit(6)
                ->get();
        });

        return view('public.home', compact('programs'));
    }

    public function tentang()
    {
        return view('public.tentang');
    }

    public function pengajar()
    {
        $instructors = Cache::remember('home.instructors', 600, function () {
            return User::where('role', 'instructor')
                ->with('instructorProfile')
                ->get();
        });

        return view('public.pengajar', compact('instructors'));
    }

    public function faq()
    {
        return view('public.faq');
    }

    public function kontak()
    {
        return view('public.kontak');
    }

    public function sendContact(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:150',
            'subject' => 'required|string|max:100',
            'message' => 'required|string|max:2000',
        ], [
            'name.required'    => 'Nama lengkap wajib diisi.',
            'email.required'   => 'Email wajib diisi.',
            'email.email'      => 'Format email tidak valid.',
            'subject.required' => 'Subjek wajib dipilih.',
            'message.required' => 'Pesan wajib diisi.',
        ]);

        logger()->info('Pesan kontak masuk', $validated);

        $targetEmail = SiteSettings::get()['email'] ?? config('mail.from.address');
        if ($targetEmail && config('mail.default') !== 'log') {
            try {
                $body = "Nama: {$validated['name']}\nEmail: {$validated['email']}\nSubjek: {$validated['subject']}\n\nPesan:\n{$validated['message']}";
                Mail::raw($body, function ($mail) use ($targetEmail, $validated) {
                    $mail->to($targetEmail)
                         ->replyTo($validated['email'], $validated['name'])
                         ->subject('[Kontak Web] ' . $validated['subject']);
                });
            } catch (\Throwable $e) {
                logger()->warning('Gagal mengirim email kontak: ' . $e->getMessage());
            }
        }

        return redirect()->route('kontak')
            ->with('success', 'Terima kasih! Pesan Anda telah kami terima. Tim kami akan segera menghubungi Anda.');
    }
}
