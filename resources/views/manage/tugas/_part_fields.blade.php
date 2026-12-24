@php
    $existingAssignment = $assignment ?? null;
    $existingQuestions = $existingAssignment ? $existingAssignment->questions : collect();
@endphp

<div class="border-t border-gray-100 pt-5 space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-gray-900">Pengaturan Tugas 2 Part & Penguncian</h3>
            <p class="text-xs text-gray-500">Part 1 adalah kuis Pilihan Ganda (dengan syarat passing grade). Part 2 adalah upload foto & rekaman untuk memantau progres offline siswa.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                Passing Grade Part 1 (Pilihan Ganda)
            </label>
            <input type="number" step="1" min="0" max="100" name="part1_passing_grade"
                   value="{{ old('part1_passing_grade', $existingAssignment?->part1_passing_grade ?? $existingAssignment?->passing_grade ?? 70) }}"
                   placeholder="Misal: 70"
                   class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
            <p class="text-[11px] text-gray-400 mt-1">Nilai minimal Part 1 agar Part 2 (Upload Foto & Rekaman) terbuka.</p>
        </div>

        <div class="flex items-center pt-5">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="is_locked" value="1"
                       {{ old('is_locked', $existingAssignment?->is_locked ?? false) ? 'checked' : '' }}
                       class="mt-0.5 rounded text-amber-600 focus:ring-amber-400 w-4 h-4">
                <span class="text-xs sm:text-sm text-gray-700">
                    <strong>🔒 Kunci Tugas Ini</strong> — siswa harus lulus tugas/materi sebelumnya lebih dulu sebelum dapat membuka tugas ini.
                </span>
            </label>
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
            Instruksi Part 2 (Upload Foto & Rekaman Progres Offline)
        </label>
        <textarea name="part2_instruction" rows="3"
                  placeholder="Contoh: Foto hasil tulisan tangan Kanji/Katakana di buku catatan Anda dan rekam suara/video membaca kalimat Bab ini."
                  class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">{{ old('part2_instruction', $existingAssignment?->part2_instruction) }}</textarea>
    </div>

    {{-- Optional Inline Part 1 Multiple Choice Question Builder --}}
    <div x-data="{ items: [] }" class="bg-gray-50 border border-gray-200 rounded-2xl p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-xs font-bold text-gray-800 uppercase tracking-wider">
                    📝 Soal Pilihan Ganda Part 1
                    @if($existingQuestions->isNotEmpty())
                        <span class="ml-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[11px]">{{ $existingQuestions->count() }} Soal Tersimpan</span>
                    @endif
                </div>
                <p class="text-[11px] text-gray-500">Tambahkan soal pilihan ganda (A/B/C/D) langsung di bawah ini atau kelola nanti melalui halaman detail tugas.</p>
            </div>
            <button type="button"
                    @click="items.push({ question_text: '', option_a: '', option_b: '', option_c: '', option_d: '', correct_option: 'A' })"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition">
                + Tambah Soal PG Part 1
            </button>
        </div>

        <template x-for="(item, idx) in items" :key="idx">
            <div class="bg-white border border-gray-200 rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-indigo-700" x-text="'Soal Baru #' + (idx + 1)"></span>
                    <button type="button" @click="items.splice(idx, 1)" class="text-xs text-red-600 hover:underline font-semibold">Hapus Baris</button>
                </div>
                <div>
                    <input type="text" :name="'questions[' + idx + '][question_text]'" x-model="item.question_text"
                           placeholder="Tulis pertanyaan pilihan ganda..." required
                           class="w-full text-xs border border-gray-200 rounded-lg px-3 py-2 focus:border-red-400 focus:outline-none">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <input type="text" :name="'questions[' + idx + '][option_a]'" x-model="item.option_a" placeholder="Pilihan A" required
                           class="text-xs border border-gray-200 rounded-lg px-3 py-2">
                    <input type="text" :name="'questions[' + idx + '][option_b]'" x-model="item.option_b" placeholder="Pilihan B" required
                           class="text-xs border border-gray-200 rounded-lg px-3 py-2">
                    <input type="text" :name="'questions[' + idx + '][option_c]'" x-model="item.option_c" placeholder="Pilihan C" required
                           class="text-xs border border-gray-200 rounded-lg px-3 py-2">
                    <input type="text" :name="'questions[' + idx + '][option_d]'" x-model="item.option_d" placeholder="Pilihan D" required
                           class="text-xs border border-gray-200 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="text-[11px] font-semibold text-gray-600 mr-2">Jawaban Benar:</label>
                    <select :name="'questions[' + idx + '][correct_option]'" x-model="item.correct_option"
                            class="text-xs border border-gray-200 rounded-lg px-3 py-1.5 font-semibold">
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
            </div>
        </template>
    </div>
</div>
