<x-dynamic-component :component="$layoutComponent">
<x-slot name="title">Kelola Hiragana & Katakana 【ひらがな、カタカナ】</x-slot>
<x-slot name="pageTitle">Hiragana & Katakana 【ひらがな、カタカナ】</x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">🔤 Hiragana & Katakana 【ひらがな、カタカナ】</h1>
            <p class="text-xs text-gray-500 mt-0.5">Kelola dan edit karakter huruf Kana, romaji, kelompok baris, dan contoh kata untuk flashcard siswa</p>
        </div>
        <a href="{{ route($routePrefix . '.kana.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm transition hover:scale-105"
           style="background: linear-gradient(135deg, #e63946, #c1121f);">
            + Tambah Karakter Kana
        </a>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-48">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari karakter, romaji, atau contoh kata..."
                       class="w-full px-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-red-300">
            </div>
            <select name="script" class="px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-red-300">
                <option value="">Semua Jenis (Hiragana & Katakana)</option>
                <option value="hiragana" {{ request('script') === 'hiragana' ? 'selected' : '' }}>ひらがな Hiragana</option>
                <option value="katakana" {{ request('script') === 'katakana' ? 'selected' : '' }}>カタカナ Katakana</option>
            </select>
            <select name="row_group" class="px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-red-300">
                <option value="">Semua Baris</option>
                @foreach($rowGroups as $group)
                    <option value="{{ $group }}" {{ request('row_group') === $group ? 'selected' : '' }}>{{ $group }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background:#e63946;">Filter</button>
            <a href="{{ route($routePrefix . '.kana.index') }}" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700">Reset</a>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3">Karakter</th>
                        <th class="px-6 py-3">Romaji</th>
                        <th class="px-6 py-3">Jenis & Baris</th>
                        <th class="px-6 py-3">Contoh Kata</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($kanas as $item)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <div class="w-11 h-11 rounded-xl {{ $item->script === 'hiragana' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700' }} flex items-center justify-center text-2xl font-bold" style="font-family:'Noto Sans JP';">
                                {{ $item->character }}
                            </div>
                        </td>
                        <td class="px-6 py-4 font-bold text-gray-900 font-mono">{{ $item->romaji }}</td>
                        <td class="px-6 py-4 text-xs">
                            <span class="inline-block px-2 py-0.5 rounded-full font-semibold {{ $item->script === 'hiragana' ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600' }}">
                                {{ $item->script === 'hiragana' ? 'ひらがな Hiragana' : 'カタカナ Katakana' }}
                            </span>
                            <div class="text-gray-400 mt-1">{{ $item->row_group }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-600">{{ $item->example_word ?? '-' }}</td>
                        <td class="px-4 py-4 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route($routePrefix . '.kana.edit', $item) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 transition">
                                    ✏️ Edit
                                </a>
                                <form method="POST" action="{{ route($routePrefix . '.kana.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus karakter {{ $item->character }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 transition">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                            Belum ada karakter Kana tersimpan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($kanas->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $kanas->links() }}</div>
        @endif
    </div>

</x-dynamic-component>
