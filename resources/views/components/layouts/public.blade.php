@php
    $siteSettings = \App\Support\SiteSettings::get();
    $siteName = $siteSettings['institution_name'] ?? 'Nihongo Learning Center';
    $fullTitle = isset($title) ? $title . ' — ' . $siteName : $siteName . ' — Kursus Bahasa Jepang, JLPT & Persiapan Kerja ke Jepang';
    $metaDescription = trim((string) ($description ?? 'Nihongo Learning Center — Lembaga Pelatihan Bahasa Jepang Terpercaya. Program JLPT N5, N4, Kaiwa, dan Persiapan Kerja ke Jepang.'));
    $metaKeywords = $keywords ?? 'kursus bahasa jepang, lpk bahasa jepang, nihongo learning center, jlpt n5, jlpt n4, belajar hiragana katakana kanji, kerja ke jepang, tokutei ginou';
    $metaRobots = $robots ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    $canonicalUrl = $canonical ?? url()->current();
    $ogTypeValue = $ogType ?? 'website';
    $ogImageUrl = $ogImage ?? asset('images/logo.png');

    $baseSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'EducationalOrganization',
                '@id' => url('/') . '#organization',
                'name' => $siteName,
                'alternateName' => $siteSettings['japanese_name'] ?? '日本語学習センター',
                'url' => url('/'),
                'logo' => asset('images/logo.png'),
                'image' => asset('images/logo.png'),
                'description' => 'Lembaga Pelatihan Kerja (LPK) dan kursus Bahasa Jepang terstruktur untuk pemula, persiapan JLPT N5/N4, percakapan Kaiwa, hingga kerja ke Jepang.',
                'telephone' => $siteSettings['phone'] ?? null,
                'email' => $siteSettings['email'] ?? null,
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $siteSettings['address'] ?? '',
                    'addressCountry' => 'ID',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '#website',
                'url' => url('/'),
                'name' => $siteName,
                'inLanguage' => 'id-ID',
                'publisher' => [
                    '@id' => url('/') . '#organization',
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ $metaKeywords }}">
    <meta name="author" content="{{ $siteName }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="theme-color" content="#e63946">
    @if(config('services.google.site_verification'))
    <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
    @endif

    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- Open Graph / Social Preview -->
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogTypeValue }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:alt" content="{{ $siteName }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">

    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <script type="application/ld+json">{!! json_encode($baseSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    {{ $schema ?? '' }}

    <!-- Google Fonts Preconnect & Optimized Font Loading -->
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;500;700&display=swap"
          onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .jp-text { font-family: 'Noto Sans JP', sans-serif; }
    </style>

    {{ $head ?? '' }}
</head>
<body class="bg-white text-gray-900 antialiased">

    {{-- Navbar --}}
    @include('components.public.navbar')

    {{-- Main Content --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    @include('components.public.footer')

    {{ $scripts ?? '' }}
</body>
</html>
