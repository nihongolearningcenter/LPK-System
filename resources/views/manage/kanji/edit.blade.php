<x-dynamic-component :component="$layoutComponent">
<x-slot name="title">Edit Kanji {{ $kanji->character }}</x-slot>
<x-slot name="pageTitle">Edit Kanji (漢字)</x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Edit Kanji (漢字): {{ $kanji->character }}</h1>
                <p class="text-xs text-gray-500 mt-0.5">Perbarui detail bacaan, arti, dan contoh kata Kanji</p>
            </div>
            <a href="{{ route($routePrefix . '.kanji.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Kembali</a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <form method="POST" action="{{ route($routePrefix . '.kanji.update', $kanji) }}" class="space-y-5">
                @csrf @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Karakter Kanji <span class="text-red-500">*</span></label>
                        <input type="text" name="character" value="{{ old('character', $kanji->character) }}" required
                               class="w-full text-2xl font-bold text-center border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400"
                               style="font-family:'Noto Sans JP';">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Level JLPT <span class="text-red-500">*</span></label>
                        <select name="jlpt_level" required class="w-full text-sm border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-red-400">
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl }}" {{ old('jlpt_level', $kanji->jlpt_level) === $lvl ? 'selected' : '' }}>JLPT {{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jumlah Goresan <span class="text-red-500">*</span></label>
                        <input type="number" name="strokes" value="{{ old('strokes', $kanji->strokes) }}" min="1" max="40" required
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-red-400">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Arti (Bahasa Indonesia) <span class="text-red-500">*</span></label>
                    <input type="text" name="meaning" value="{{ old('meaning', $kanji->meaning) }}" required
                           class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">音読み (On'yomi)</label>
                        <input type="text" name="onyomi" value="{{ old('onyomi', $kanji->onyomi) }}"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400"
                               style="font-family:'Noto Sans JP';">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">訓読み (Kun'yomi)</label>
                        <input type="text" name="kunyomi" value="{{ old('kunyomi', $kanji->kunyomi) }}"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400"
                               style="font-family:'Noto Sans JP';">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Contoh Kosakata (1 baris per contoh)</label>
                    <textarea name="examples_text" rows="4"
                              class="w-full text-sm border border-gray-200 rounded-xl p-3 focus:outline-none focus:border-red-400">{{ old('examples_text', implode("\n", $kanji->examples ?? [])) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Urutan Tampil</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $kanji->sort_order) }}" min="0"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                    </div>

                    <label class="flex items-center gap-2.5 pt-4 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $kanji->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 text-red-600 rounded border-gray-300">
                        <span class="text-sm font-medium text-gray-700">Aktifkan di portal siswa</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route($routePrefix . '.kanji.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl">Batal</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm"
                            style="background: linear-gradient(135deg, #e63946, #c1121f);">
                        💾 Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-dynamic-component>
