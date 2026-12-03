<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Centralized helper for institution settings stored in storage/app/settings.json.
 */
class SiteSettings
{
    public const FILE = 'settings.json';
    public const CACHE_KEY = 'site.settings';

    public static function defaults(): array
    {
        return [
            'institution_name' => 'LPK Nihongo Learning Center',
            'japanese_name'    => '日本語学習センター',
            'permit_number'    => '560/342/LPK/2024',
            'director_name'    => 'Kenji Sato, M.Ed.',
            'email'            => 'info@nihongo-lc.id',
            'phone'            => '021-7890123',
            'whatsapp'         => '0812-3456-7890',
            'address'          => 'Jl. Raya Sakura No. 12, Kebayoran Baru, Jakarta Selatan',
            'bank_name'        => 'Bank Central Asia (BCA)',
            'bank_account'     => '123-456-7890',
            'bank_holder'      => 'LPK NIHONGO LEARNING CENTER',
            'registration_fee' => 250000,
            'academic_year'    => '2026/2027',
        ];
    }

    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, function () {
            $defaults = self::defaults();

            if (Storage::exists(self::FILE)) {
                $data = json_decode((string) Storage::get(self::FILE), true);
                if (is_array($data)) {
                    return array_merge($defaults, array_filter($data, fn ($v) => $v !== null && $v !== ''));
                }
            }

            return $defaults;
        });
    }

    public static function save(array $data): void
    {
        $merged = array_merge(self::defaults(), $data);
        Storage::put(self::FILE, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Normalize Indonesian/international phone number into E.164 digits without '+' for wa.me links.
     */
    public static function formatWhatsappNumber(?string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);

        if ($digits === '') {
            return '6281234567890';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    public static function whatsappUrl(?string $text = null): string
    {
        $settings = self::get();
        $number = self::formatWhatsappNumber($settings['whatsapp'] ?? '');
        $url = 'https://wa.me/' . $number;

        if ($text !== null && $text !== '') {
            $url .= '?text=' . urlencode($text);
        }

        return $url;
    }
}
