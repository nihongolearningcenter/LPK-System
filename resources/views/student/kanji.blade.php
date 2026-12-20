<x-layouts.student>
<x-slot name="title">Kanji (漢字) — {{ $level }}</x-slot>
<x-slot name="pageTitle">Modul Kanji (漢字)</x-slot>

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">🈳 Kanji (漢字) — {{ $level }}</h1>
            <p class="text-sm text-gray-500 mt-0.5">Pelajari cara baca Kun'yomi, On'yomi, arti kata, serta latih dengan Mode Flashcard</p>
        </div>

        {{-- Level switch pills --}}
        <div class="flex flex-wrap items-center gap-2 bg-white rounded-2xl border border-gray-100 p-1 w-fit shadow-sm">
            @foreach($availableLevels as $lvl)
            <a href="{{ route('student.kanji', ['level' => $lvl, 'mode' => $mode ?? 'list']) }}"
               class="px-4 py-1.5 rounded-xl text-sm font-semibold transition {{ $level === $lvl ? 'bg-red-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50' }}">
                JLPT {{ $lvl }}
            </a>
            @endforeach
        </div>
    </div>

    <div x-data="{
        tab: '{{ $mode ?? 'list' }}',
        activeKanji: null,
        cards: {{ Js::from($kanjis) }},
        current: 0,
        flipped: false,
        done: [],
        openModal(item) { this.activeKanji = item; },
        closeModal() { this.activeKanji = null; },
        shuffleCards() {
            const arr = [...this.cards];
            for (let i = arr.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [arr[i], arr[j]] = [arr[j], arr[i]];
            }
            this.cards = arr;
            this.current = 0;
            this.flipped = false;
            this.done = [];
        },
        get card() { return this.cards[this.current] || { kanji: '日', onyomi: '-', kunyomi: '-', meaning: '-', strokes: 1, examples: [] }; },
        get progress() { return this.cards.length ? Math.round(((this.current + 1) / this.cards.length) * 100) : 0; },
        next() { this.flipped = false; if (this.current < this.cards.length - 1) { setTimeout(() => this.current++, 150); } },
        prev() { this.flipped = false; if (this.current > 0) { setTimeout(() => this.current--, 150); } },
        know() { if (!this.done.includes(this.current)) { this.done.push(this.current); } this.next(); },
        restart() { this.current = 0; this.flipped = false; this.done = []; }
    }" class="space-y-6">

        {{-- Mode Toggle --}}
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div class="flex gap-2 bg-white rounded-2xl border border-gray-100 p-1 w-fit shadow-sm">
                <button @click="tab = 'list'"
                        :class="tab === 'list' ? 'bg-red-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-sm font-semibold transition">
                    📋 Daftar Kanji
                </button>
                <button @click="tab = 'flashcard'"
                        :class="tab === 'flashcard' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-700 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5">
                    <span>🃏</span> Mode Flashcard
                </button>
            </div>
        </div>

        {{-- Grid Kanji Mode --}}
        <div x-show="tab === 'list'" x-transition>
            @if(count($kanjis) > 0)
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                @foreach($kanjis as $item)
                <div @click="openModal({{ Js::from($item) }})"
                     class="bg-white rounded-2xl border border-gray-100 p-5 hover:shadow-lg hover:border-red-200 transition cursor-pointer flex flex-col items-center text-center group">
                    <div class="text-4xl font-bold text-gray-800 mb-2 group-hover:text-red-600 group-hover:scale-110 transition duration-300"
                         style="font-family: 'Noto Sans JP';">
                        {{ $item['kanji'] }}
                    </div>
                    <div class="text-xs font-semibold text-gray-900 mb-0.5">{{ $item['meaning'] }}</div>
                    <div class="text-[11px] text-gray-400 line-clamp-1">{{ $item['onyomi'] }}</div>
                    <span class="mt-3 text-[10px] font-medium bg-red-50 text-red-600 px-2 py-0.5 rounded-full">
                        {{ $item['strokes'] }} Goresan
                    </span>
                </div>
                @endforeach
            </div>
            @else
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-400 text-sm">
                Belum ada data Kanji untuk level JLPT {{ $level }}.
            </div>
            @endif
        </div>

        {{-- Flashcard Kanji Mode --}}
        <div x-show="tab === 'flashcard'" x-transition x-cloak class="max-w-xl mx-auto py-2">
            <template x-if="cards.length > 0">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <button @click="shuffleCards()"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                            🔀 Acak Kartu
                        </button>
                        <span class="text-xs font-mono text-gray-500">
                            <span x-text="current + 1"></span>/<span x-text="cards.length"></span>
                        </span>
                    </div>

                    <div class="w-full bg-gray-200 rounded-full h-2 mb-6 overflow-hidden">
                        <div class="bg-red-600 h-2 rounded-full transition-all duration-300" :style="'width:' + progress + '%'"></div>
                    </div>

                    {{-- 3D Card --}}
                    <div class="relative" style="perspective: 1000px; height: 340px;">
                        <div @click="flipped = !flipped"
                             class="absolute inset-0 cursor-pointer transition-transform duration-500"
                             :style="flipped ? 'transform: rotateY(180deg); transform-style: preserve-3d;' : 'transform-style: preserve-3d;'">

                            {{-- Front --}}
                            <div class="absolute inset-0 rounded-3xl shadow-xl flex flex-col items-center justify-center text-white p-8 select-none"
                                 style="background: linear-gradient(135deg, #e63946, #9b111e); backface-visibility: hidden;">
                                <div class="text-xs font-semibold uppercase tracking-widest text-white/70 mb-2">
                                    漢字 {{ $level }} • <span x-text="card.strokes"></span> Goresan
                                </div>
                                <div class="text-7xl sm:text-8xl font-black mb-4 text-center" style="font-family:'Noto Sans JP';" x-text="card.kanji"></div>
                                <div class="text-white/60 text-xs">
                                    Klik kartu untuk melihat arti & cara baca
                                </div>
                            </div>

                            {{-- Back --}}
                            <div class="absolute inset-0 rounded-3xl bg-white border-2 border-red-100 shadow-xl flex flex-col items-center justify-center p-6 sm:p-8 select-none overflow-y-auto"
                                 style="backface-visibility: hidden; transform: rotateY(180deg);">
                                <div class="text-xs font-semibold text-gray-400 uppercase tracking-widest mb-1">Arti Kanji</div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-4 text-center" x-text="card.meaning"></div>

                                <div class="w-full grid grid-cols-2 gap-3 bg-gray-50 rounded-2xl p-3.5 text-center border border-gray-100 mb-3">
                                    <div>
                                        <div class="text-[11px] font-semibold text-gray-400 uppercase">On'yomi</div>
                                        <div class="text-sm font-bold text-gray-800" x-text="card.onyomi" style="font-family:'Noto Sans JP';"></div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] font-semibold text-gray-400 uppercase">Kun'yomi</div>
                                        <div class="text-sm font-bold text-gray-800" x-text="card.kunyomi" style="font-family:'Noto Sans JP';"></div>
                                    </div>
                                </div>

                                <div x-show="card.examples && card.examples.length > 0" class="w-full text-left space-y-1">
                                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Contoh:</div>
                                    <template x-for="(ex, i) in (card.examples || []).slice(0, 2)" :key="i">
                                        <div class="text-xs text-gray-700 bg-red-50/60 px-3 py-1.5 rounded-lg" style="font-family:'Noto Sans JP';" x-text="ex"></div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Controls --}}
                    <div class="flex items-center justify-center gap-4 mt-7">
                        <button @click="prev()" :disabled="current === 0"
                                class="p-3.5 rounded-2xl border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 transition disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button @click="know()"
                                class="px-8 py-3.5 rounded-2xl font-bold text-white text-sm transition hover:scale-105 shadow-md flex items-center gap-2"
                                style="background: linear-gradient(135deg, #10b981, #059669);">
                            <span>✅</span> Sudah Hafal (<span x-text="done.length"></span>)
                        </button>
                        <button @click="next()" :disabled="current === cards.length - 1"
                                class="p-3.5 rounded-2xl border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 transition disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>

                    <div x-show="current === cards.length - 1 && flipped" class="mt-6 text-center">
                        <div class="bg-green-50 border border-green-200 rounded-3xl p-6">
                            <div class="text-3xl mb-2">🎉 お疲れ様でした！</div>
                            <div class="font-bold text-gray-900 mb-1">Semua kartu Kanji {{ $level }} selesai!</div>
                            <button @click="restart()" class="mt-3 px-5 py-2 rounded-xl text-sm font-semibold text-white bg-red-600 hover:bg-red-700 transition">
                                🔄 Ulangi Sesi
                            </button>
                        </div>
                    </div>
                </div>
            </template>
            <template x-if="cards.length === 0">
                <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-400 text-sm">
                    Belum ada kartu Kanji untuk level JLPT {{ $level }}.
                </div>
            </template>
        </div>

        {{-- Detail Modal --}}
        <div x-show="activeKanji" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="closeModal()"
                 class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl relative animate-in fade-in zoom-in duration-200">
                <button @click="closeModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <div class="flex items-center gap-5 mb-6">
                    <div class="w-20 h-20 rounded-2xl flex items-center justify-center text-5xl font-bold text-white shadow-md flex-shrink-0"
                         style="background: linear-gradient(135deg, #e63946, #c1121f); font-family: 'Noto Sans JP';">
                        <span x-text="activeKanji?.kanji"></span>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-red-600 uppercase tracking-wider mb-1">
                            Kanji {{ $level }} • <span x-text="activeKanji?.strokes"></span> Goresan
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900" x-text="activeKanji?.meaning"></h2>
                    </div>
                </div>

                <div class="space-y-4 text-sm bg-gray-50 rounded-2xl p-5 mb-6">
                    <div>
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">音読み (On'yomi - Cara baca Cina)</div>
                        <div class="font-bold text-gray-800" x-text="activeKanji?.onyomi"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">訓読み (Kun'yomi - Cara baca Jepang)</div>
                        <div class="font-bold text-gray-800" x-text="activeKanji?.kunyomi"></div>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Contoh Kotoba Terkait</h3>
                    <div class="space-y-2">
                        <template x-for="(ex, idx) in activeKanji?.examples" :key="idx">
                            <div class="p-3 bg-white border border-gray-100 rounded-xl text-sm font-medium text-gray-700 flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                <span x-text="ex" style="font-family: 'Noto Sans JP';"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100 flex justify-end">
                    <button @click="closeModal()" class="px-5 py-2 rounded-xl text-sm font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

</x-layouts.student>
