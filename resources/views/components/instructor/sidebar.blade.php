@php
$menu = [
    ['icon' => '📊', 'label' => 'Dashboard',    'route' => 'instructor.dashboard',    'active' => 'instructor.dashboard'],
    ['icon' => '🗓️', 'label' => 'Jadwal',       'route' => 'instructor.jadwal',       'active' => 'instructor.jadwal'],
    ['icon' => '🏫', 'label' => 'Kelas Saya',   'route' => 'instructor.kelas.index',  'active' => 'instructor.kelas.*'],
    ['icon' => '📖', 'label' => 'Materi & Tugas', 'route' => 'instructor.materi.index', 'active' => ['instructor.materi.*', 'instructor.tugas.*']],
    ['icon' => '🔤', 'label' => 'Hiragana & Katakana 【ひらがな、カタカナ】', 'route' => 'instructor.kana.index', 'active' => 'instructor.kana.*'],
    ['icon' => '🈳', 'label' => 'Kanji (漢字)', 'route' => 'instructor.kanji.index',  'active' => 'instructor.kanji.*'],
    ['icon' => '📝', 'label' => 'Kotoba 言葉',  'route' => 'instructor.kotoba.index', 'active' => 'instructor.kotoba.*'],
    ['icon' => '❓', 'label' => 'Bank Soal',     'route' => 'instructor.soal.index',   'active' => 'instructor.soal.*'],
    ['icon' => '📝', 'label' => 'Ujian',         'route' => 'instructor.ujian.index',  'active' => 'instructor.ujian.*'],
    ['icon' => '✅', 'label' => 'Nilai',         'route' => 'instructor.nilai',        'active' => 'instructor.nilai*'],
];
@endphp
<aside class="fixed lg:static inset-y-0 left-0 z-30 flex flex-col w-64 bg-indigo-900 min-h-screen flex-shrink-0 transition-transform duration-300 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex items-center justify-between gap-3 px-5 py-5 border-b border-indigo-800">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/icon.png') }}" alt="Logo" class="w-10 h-10 rounded-xl object-cover shadow-sm flex-shrink-0">
            <div class="min-w-0">
                <div class="text-white font-bold text-sm truncate">LPK NIHONGO</div>
                <div class="text-indigo-300 text-xs">Panel Pengajar</div>
            </div>
        </div>
        <button type="button" @click="sidebarOpen = false" aria-label="Tutup menu"
                class="p-1.5 rounded-lg text-indigo-300 hover:text-white hover:bg-indigo-800 lg:hidden">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-0.5">
        @foreach($menu as $item)
            <a href="{{ $item['route'] !== '#' ? route($item['route']) : '#' }}"
               @click="sidebarOpen = false"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all
                      {{ request()->routeIs($item['active'])
                         ? 'bg-indigo-600 text-white'
                         : 'text-indigo-300 hover:bg-indigo-800 hover:text-white' }}">
                <span>{{ $item['icon'] }}</span>
                <span class="leading-snug">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
    <div class="px-3 py-4 border-t border-indigo-800">
        <div class="flex items-center gap-2.5 px-3 py-2">
            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
                 class="w-7 h-7 rounded-full object-cover ring-1 ring-white/30 flex-shrink-0">
            <div class="text-indigo-200 text-sm font-medium truncate">{{ auth()->user()->name }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="w-full text-left px-3 py-2 text-indigo-300 hover:text-white text-sm rounded-lg hover:bg-indigo-800 transition">
                ← Keluar
            </button>
        </form>
    </div>
</aside>
