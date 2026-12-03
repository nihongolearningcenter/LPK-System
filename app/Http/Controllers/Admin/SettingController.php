<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteSettings;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = SiteSettings::get();
        return view('admin.pengaturan.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'institution_name' => 'required|string|max:255',
            'japanese_name'    => 'nullable|string|max:255',
            'permit_number'    => 'nullable|string|max:255',
            'director_name'    => 'nullable|string|max:255',
            'email'            => 'required|email',
            'phone'            => 'nullable|string|max:50',
            'whatsapp'         => 'nullable|string|max:50',
            'address'          => 'nullable|string',
            'bank_name'        => 'nullable|string|max:100',
            'bank_account'     => 'nullable|string|max:100',
            'bank_holder'      => 'nullable|string|max:100',
            'registration_fee' => 'nullable|numeric|min:0',
            'academic_year'    => 'nullable|string|max:50',
        ]);

        SiteSettings::save($validated);

        return redirect()->route('admin.pengaturan.index')
                         ->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
