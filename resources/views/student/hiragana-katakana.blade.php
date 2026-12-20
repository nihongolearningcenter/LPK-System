<x-layouts.student>
<x-slot name="title">Hiragana & Katakana 【ひらがな、カタカナ】</x-slot>
<x-slot name="pageTitle">Hiragana & Katakana 【ひらがな、カタカナ】</x-slot>

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">🔤 Hiragana & Katakana 【ひらがな、カタカナ】</h1>
            <p class="text-sm text-gray-500 mt-0.5">Pelajari alfabet dasar bahasa Jepang dan latih hafalan Anda dengan Mode Flashcard</p>
        </div>
    </div>

    {{-- Tab + Flashcard Alpine State --}}
    <div x-data="{
        tab: '{{ $initialTab ?? 'hiragana' }}',
        allCards: {{ Js::from($flashcards ?? []) }},
        scriptFilter: '{{ $initialScriptFilter ?? 'all' }}',
        cards: [],
        current: 0,
        flipped: false,
        done: [],
        init() {
            this.applyFilter(this.scriptFilter);
        },
        applyFilter(filter) {
            this.scriptFilter = filter;
            const list = filter === 'all'
                ? [...this.allCards]
                : this.allCards.filter(c => c.script === filter);
            this.cards = list;
            this.current = 0;
            this.flipped = false;
            this.done = [];
        },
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
        get card() { return this.cards[this.current] || { char: 'あ', romaji: 'a', script: 'hiragana', group: 'Vokal', example: '' }; },
        get progress() { return this.cards.length ? Math.round(((this.current + 1) / this.cards.length) * 100) : 0; },
        next() { this.flipped = false; if (this.current < this.cards.length - 1) { setTimeout(() => this.current++, 150); } },
        prev() { this.flipped = false; if (this.current > 0) { setTimeout(() => this.current--, 150); } },
        know() { if (!this.done.includes(this.current)) { this.done.push(this.current); } this.next(); },
        restart() { this.current = 0; this.flipped = false; this.done = []; }
    }" class="space-y-6">

        {{-- Mode & Script Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2 bg-white rounded-2xl border border-gray-100 p-1 w-fit shadow-sm">
                <button @click="tab = 'hiragana'"
                        :class="tab === 'hiragana' ? 'bg-red-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'"
                        class="px-4 sm:px-5 py-2 rounded-xl text-sm font-semibold transition">
                    ひらがな Hiragana
                </button>
                <button @click="tab = 'katakana'"
                        :class="tab === 'katakana' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'"
                        class="px-4 sm:px-5 py-2 rounded-xl text-sm font-semibold transition">
                    カタカナ Katakana
                </button>
                <button @click="tab = 'flashcard'"
                        :class="tab === 'flashcard' ? 'bg-gray-900 text-white shadow-sm' : 'text-gray-700 hover:bg-gray-50'"
                        class="px-4 sm:px-5 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5">
                    <span>🃏</span> Mode Flashcard
                </button>
            </div>
        </div>

        {{-- Hiragana Panel --}}
        <div x-show="tab === 'hiragana'" x-transition class="space-y-4">
            @forelse($hiraganaGroups as $row => $chars)
            <div class="bg-white rounded-2xl border border-gray-100 p-4">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">{{ $row }}</div>
                <div class="flex gap-2 flex-wrap">
                    @foreach($chars as $item)
                    <div class="flex flex-col items-center justify-center w-16 h-16 rounded-xl border border-gray-100 hover:border-red-200 hover:bg-red-50 transition cursor-default group"
                         title="{{ $item->example_word }}">
                        <span class="text-2xl font-bold text-gray-800 group-hover:text-red-600 transition" style="font-family:'Noto Sans JP';">{{ $item->character }}</span>
                        <span class="text-xs text-gray-400 mt-0.5">{{ $item->romaji }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-400 text-sm">
                Belum ada data karakter Hiragana yang aktif.
            </div>
            @endforelse
        </div>

        {{-- Katakana Panel --}}
        <div x-show="tab === 'katakana'" x-transition x-cloak class="space-y-4">
            @forelse($katakanaGroups as $row => $chars)
            <div class="bg-white rounded-2xl border border-gray-100 p-4">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">{{ $row }}</div>
                <div class="flex gap-2 flex-wrap">
                    @foreach($chars as $item)
                    <div class="flex flex-col items-center justify-center w-16 h-16 rounded-xl border border-gray-100 hover:border-blue-200 hover:bg-blue-50 transition cursor-default group"
                         title="{{ $item->example_word }}">
                        <span class="text-2xl font-bold text-gray-800 group-hover:text-blue-600 transition" style="font-family:'Noto Sans JP';">{{ $item->character }}</span>
                        <span class="text-xs text-gray-400 mt-0.5">{{ $item->romaji }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-400 text-sm">
                Belum ada data karakter Katakana yang aktif.
            </div>
            @endforelse
        </div>

        {{-- Flashcard Panel --}}
        <div x-show="tab === 'flashcard'" x-transition x-cloak class="max-w-xl mx-auto py-2">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-1.5">
                    <button @click="applyFilter('all')"
                            :class="scriptFilter === 'all' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition">Semua</button>
                    <button @click="applyFilter('hiragana')"
                            :class="scriptFilter === 'hiragana' ? 'bg-red-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition">ひらがな</button>
                    <button @click="applyFilter('katakana')"
                            :class="scriptFilter === 'katakana' ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition">カタカナ</button>
                </div>

                <div class="flex items-center gap-2">
                    <button @click="shuffleCards()"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                        🔀 Acak
                    </button>
                    <span class="text-xs font-mono text-gray-500">
                        <span x-text="cards.length ? current + 1 : 0"></span>/<span x-text="cards.length"></span>
                    </span>
                </div>
            </div>

            {{-- Progress Bar --}}
            <div class="w-full bg-gray-200 rounded-full h-2 mb-6 overflow-hidden">
                <div class="bg-red-600 h-2 rounded-full transition-all duration-300" :style="'width:' + progress + '%'"></div>
            </div>

            <template x-if="cards.length > 0">
                <div>
                    {{-- 3D Card --}}
                    <div class="relative" style="perspective: 1000px; height: 310px;">
                        <div @click="flipped = !flipped"
                             class="absolute inset-0 cursor-pointer transition-transform duration-500"
                             :style="flipped ? 'transform: rotateY(180deg); transform-style: preserve-3d;' : 'transform-style: preserve-3d;'">

                            {{-- Front --}}
                            <div class="absolute inset-0 rounded-3xl shadow-xl flex flex-col items-center justify-center text-white p-8 select-none"
                                 :style="card.script === 'katakana'
                                     ? 'background: linear-gradient(135deg, #2563eb, #1e3a8a); backface-visibility: hidden;'
                                     : 'background: linear-gradient(135deg, #e63946, #9b111e); backface-visibility: hidden;'">
                                <div class="text-xs font-semibold uppercase tracking-widest text-white/70 mb-2"
                                     x-text="card.script === 'katakana' ? 'カタカナ • Katakana' : 'ひらがな • Hiragana'"></div>
                                <div class="text-7xl sm:text-8xl font-black mb-4 text-center" style="font-family:'Noto Sans JP';" x-text="card.char"></div>
                                <div class="text-white/60 text-xs flex items-center gap-1.5">
                                    Klik kartu untuk melihat cara baca
                                </div>
                            </div>

                            {{-- Back --}}
                            <div class="absolute inset-0 rounded-3xl bg-white border-2 border-red-100 shadow-xl flex flex-col items-center justify-center p-8 select-none"
                                 style="backface-visibility: hidden; transform: rotateY(180deg);">
                                <div class="text-xs font-semibold text-gray-400 uppercase tracking-widest mb-1" x-text="card.group"></div>
                                <div class="text-5xl font-black text-gray-900 font-mono mb-4" x-text="card.romaji"></div>
                                <div x-show="card.example" class="w-full bg-gray-50 rounded-2xl p-4 text-center border border-gray-100">
                                    <div class="text-xs text-gray-400 mb-1">Contoh Kata:</div>
                                    <div class="text-sm font-semibold text-gray-800" style="font-family:'Noto Sans JP';" x-text="card.example"></div>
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
                            <div class="font-bold text-gray-900 mb-1">Semua kartu Kana telah selesai!</div>
                            <button @click="restart()" class="mt-3 px-5 py-2 rounded-xl text-sm font-semibold text-white bg-red-600 hover:bg-red-700 transition">
                                🔄 Ulangi Sesi
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Tips --}}
        <div class="bg-gradient-to-r from-amber-50 to-yellow-50 border border-amber-100 rounded-2xl p-5">
            <div class="flex items-start gap-3">
                <span class="text-2xl">💡</span>
                <div>
                    <div class="font-semibold text-gray-900 mb-1">Tips Belajar</div>
                    <p class="text-sm text-gray-600">Hafalkan 5 karakter per hari secara konsisten, lalu uji ingatan Anda menggunakan tab <strong>Mode Flashcard</strong> di atas atau latih kosakata di halaman <a href="{{ route('student.kosakata.flashcard') }}" class="text-red-600 hover:underline">Flashcard Kotoba 言葉</a>.</p>
                </div>
            </div>
        </div>
    </div>

</x-layouts.student>
