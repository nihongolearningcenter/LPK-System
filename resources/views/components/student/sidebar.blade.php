@php
$user = auth()->user();
$canAccessLearning = $user ? $user->canAccessLearningFeatures() : false;

$menu = [
    ['icon' => '🏠', 'label' => 'Beranda',          'route' => 'student.dashboard'],
    ['icon' => '👤', 'label' => 'Profil Saya',       'route' => 'student.profil.edit'],
    ['icon' => '📚', 'label' => 'Program Saya',      'route' => 'student.program'],
];

if ($canAccessLearning) {
    $menu = array_merge($menu, [
        ['icon' => '🗓️', 'label' => 'Jadwal Belajar',   'route' => 'student.jadwal',            'match' => 'student.jadwal*'],
        ['icon' => '📖', 'label' => 'Materi & Tugas',   'route' => 'student.materi.index',      'match' => ['student.materi.*', 'student.tugas.*']],
        ['icon' => '🔤', 'label' => 'Hiragana & Katakana 【ひらがな、カタカナ】', 'route' => 'student.hiragana-katakana', 'match' => 'student.hiragana-katakana*'],
        ['icon' => '🈳', 'label' => 'Kanji (漢字)',     'route' => 'student.kanji',             'match' => 'student.kanji*'],
        ['icon' => '📝', 'label' => 'Kotoba 言葉',      'route' => 'student.kosakata.index',    'match' => 'student.kosakata.*'],
        ['icon' => '🎯', 'label' => 'Latihan JLPT',     'route' => 'student.jlpt.index',        'match' => 'student.jlpt.*'],
        ['icon' => '📋', 'label' => 'Ujian Online',     'route' => 'student.ujian.index',       'match' => 'student.ujian.*'],
        ['icon' => '📊', 'label' => 'Hasil Belajar',    'route' => 'student.hasil.index',       'match' => 'student.hasil.*'],
        ['icon' => '📈', 'label' => 'Progres',          'route' => 'student.progres',           'match' => 'student.progres*'],
    ]);
}

$menu = array_merge($menu, [
    ['icon' => '💳', 'label' => 'Pembayaran',        'route' => 'student.pembayaran.index'],
    ['icon' => '📣', 'label' => 'Pengumuman',        'route' => 'student.pengumuman.index'],
    ['icon' => '🏆', 'label' => 'Sertifikat',        'route' => 'student.sertifikat.index'],
]);
@endphp

{{-- Mobile Overlay --}}
<div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false"
     class="fixed inset-0 z-20 bg-black/50 lg:hidden"></div>

{{-- Sidebar --}}
<aside class="fixed lg:static inset-y-0 left-0 z-30 flex flex-col w-64 bg-white border-r border-gray-200 transition-transform duration-300 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    {{-- Logo --}}
    <div class="flex items-center justify-between gap-3 px-5 py-5 border-b border-gray-100">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/icon.png') }}" alt="Logo" class="w-10 h-10 rounded-xl object-cover shadow-sm flex-shrink-0">
            <div class="min-w-0">
                <div class="font-bold text-gray-900 text-sm truncate">LPK NIHONGO</div>
                <div class="text-xs text-red-600 font-medium">Portal Siswa</div>
            </div>
        </div>
        <button type="button" @click="sidebarOpen = false" aria-label="Tutup menu"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 lg:hidden">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-0.5">
        @foreach($menu as $item)
            <a href="{{ route($item['route']) }}"
               @click="sidebarOpen = false"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all
                      {{ request()->routeIs($item['match'] ?? $item['route'])
                         ? 'bg-red-50 text-red-600 font-semibold'
                         : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                <span class="text-base flex-shrink-0">{{ $item['icon'] }}</span>
                <span class="leading-snug">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- User & Logout --}}
    <div class="px-3 py-4 border-t border-gray-100">
        <div class="flex items-center gap-3 px-3 py-2 mb-1">
            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
                 class="w-8 h-8 rounded-full object-cover ring-2 ring-red-500/20 shadow-xs flex-shrink-0">
            <div class="min-w-0">
                <div class="text-sm font-medium text-gray-900 truncate">{{ auth()->user()->name }}</div>
                <div class="text-xs text-gray-400">Siswa</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm text-gray-500 hover:bg-red-50 hover:text-red-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
</aside>
