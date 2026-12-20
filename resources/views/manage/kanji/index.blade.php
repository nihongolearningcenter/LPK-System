<x-dynamic-component :component="$layoutComponent">
<x-slot name="title">Kelola Kanji (漢字)</x-slot>
<x-slot name="pageTitle">Kelola Kanji (漢字)</x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">🈳 Daftar Kanji (漢字)</h1>
            <p class="text-xs text-gray-500 mt-0.5">Kelola dan edit karakter Kanji, cara baca On'yomi/Kun'yomi, arti, serta contoh kata untuk modul & flashcard siswa</p>
        </div>
        <a href="{{ route($routePrefix . '.kanji.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm transition hover:scale-105"
           style="background: linear-gradient(135deg, #e63946, #c1121f);">
            + Tambah Kanji Baru
        </a>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-48">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari karakter, arti, atau cara baca..."
                       class="w-full px-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-red-300">
            </div>
            <select name="jlpt_level" class="px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-red-300">
                <option value="">Semua Level JLPT</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl }}" {{ request('jlpt_level') === $lvl ? 'selected' : '' }}>JLPT {{ $lvl }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background:#e63946;">Filter</button>
            <a href="{{ route($routePrefix . '.kanji.index') }}" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-700">Reset</a>
        </form>
    </div>

    {{-- Grid/Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3">Kanji</th>
                        <th class="px-6 py-3">Arti & Level</th>
                        <th class="px-6 py-3">On'yomi / Kun'yomi</th>
                        <th class="px-4 py-3 text-center">Goresan</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($kanjis as $item)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <div class="w-12 h-12 rounded-xl bg-red-50 text-red-700 flex items-center justify-center text-3xl font-bold" style="font-family:'Noto Sans JP';">
                                {{ $item->character }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900">{{ $item->meaning }}</div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-600">
                                JLPT {{ $item->jlpt_level }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-600">
                            <div><span class="text-gray-400">On:</span> {{ $item->onyomi ?? '-' }}</div>
                            <div class="mt-0.5"><span class="text-gray-400">Kun:</span> {{ $item->kunyomi ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-4 text-center text-xs font-semibold text-gray-700">{{ $item->strokes }}</td>
                        <td class="px-4 py-4 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route($routePrefix . '.kanji.edit', $item) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 transition">
                                    ✏️ Edit
                                </a>
                                <form method="POST" action="{{ route($routePrefix . '.kanji.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus Kanji {{ $item->character }}?')">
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
                            Belum ada data Kanji (漢字).
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($kanjis->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $kanjis->links() }}</div>
        @endif
    </div>

</x-dynamic-component>
