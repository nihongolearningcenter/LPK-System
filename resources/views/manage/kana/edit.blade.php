<x-dynamic-component :component="$layoutComponent">
<x-slot name="title">Edit Karakter {{ $kana->character }}</x-slot>
<x-slot name="pageTitle">Edit Hiragana / Katakana</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Edit Karakter Kana: {{ $kana->character }}</h1>
                <p class="text-xs text-gray-500 mt-0.5">Perbarui huruf Kana, romaji, atau contoh kata</p>
            </div>
            <a href="{{ route($routePrefix . '.kana.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Kembali</a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <form method="POST" action="{{ route($routePrefix . '.kana.update', $kana) }}" class="space-y-5">
                @csrf @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jenis Huruf <span class="text-red-500">*</span></label>
                        <select name="script" required class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                            <option value="hiragana" {{ old('script', $kana->script) === 'hiragana' ? 'selected' : '' }}>ひらがな Hiragana</option>
                            <option value="katakana" {{ old('script', $kana->script) === 'katakana' ? 'selected' : '' }}>カタカナ Katakana</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Kelompok Baris <span class="text-red-500">*</span></label>
                        <select name="row_group" required class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                            @foreach($rowGroups as $group)
                                <option value="{{ $group }}" {{ old('row_group', $kana->row_group) === $group ? 'selected' : '' }}>{{ $group }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Karakter Kana <span class="text-red-500">*</span></label>
                        <input type="text" name="character" value="{{ old('character', $kana->character) }}" required
                               class="w-full text-2xl font-bold text-center border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400"
                               style="font-family:'Noto Sans JP';">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Romaji <span class="text-red-500">*</span></label>
                        <input type="text" name="romaji" value="{{ old('romaji', $kana->romaji) }}" required
                               class="w-full text-sm font-mono border border-gray-200 rounded-xl px-4 py-3 focus:outline-none focus:border-red-400">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Contoh Kata</label>
                    <input type="text" name="example_word" value="{{ old('example_word', $kana->example_word) }}"
                           class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Urutan Tampil</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $kana->sort_order) }}" min="0"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:border-red-400">
                    </div>
                    <label class="flex items-center gap-2.5 pt-4 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $kana->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 text-red-600 rounded border-gray-300">
                        <span class="text-sm font-medium text-gray-700">Aktifkan di portal siswa</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route($routePrefix . '.kana.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl">Batal</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm"
                            style="background: linear-gradient(135deg, #e63946, #c1121f);">
                        💾 Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-dynamic-component>
