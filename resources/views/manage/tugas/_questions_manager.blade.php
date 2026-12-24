{{-- Kelola Soal Pilihan Ganda Part 1 --}}
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
        <div>
            <h2 class="font-bold text-gray-900 text-base">📝 Part 1: Bank Soal Pilihan Ganda ({{ $assignment->questions->count() }} Soal)</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Passing Grade Part 1: <strong class="text-amber-700">{{ \App\Support\LessonProgression::formatScore($assignment->effectivePassingGrade()) }}</strong>
                • Part 2 (Upload Foto & Rekaman) otomatis terbuka setelah siswa lulus Part 1.
            </p>
        </div>
    </div>

    @if($assignment->questions->isNotEmpty())
        <div class="space-y-3 mb-5">
            @foreach($assignment->questions as $idx => $q)
            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/70 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="space-y-1.5 text-xs">
                    <div class="font-bold text-gray-900">{{ $idx + 1 }}. {{ $q->question_text }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-gray-600">
                        <span class="{{ $q->correct_option === 'A' ? 'font-bold text-emerald-700' : '' }}">A. {{ $q->option_a }}</span>
                        <span class="{{ $q->correct_option === 'B' ? 'font-bold text-emerald-700' : '' }}">B. {{ $q->option_b }}</span>
                        <span class="{{ $q->correct_option === 'C' ? 'font-bold text-emerald-700' : '' }}">C. {{ $q->option_c }}</span>
                        <span class="{{ $q->correct_option === 'D' ? 'font-bold text-emerald-700' : '' }}">D. {{ $q->option_d }}</span>
                    </div>
                    <div class="text-[11px] font-semibold text-emerald-700">Kunci Jawaban: {{ $q->correct_option }}</div>
                </div>
                <form method="POST" action="{{ route($questionDestroyRoute, [$assignment, $q]) }}"
                      onsubmit="return confirm('Hapus soal pilihan ganda ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100">
                        🗑️ Hapus
                    </button>
                </form>
            </div>
            @endforeach
        </div>
    @else
        <div class="p-4 mb-5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
            Belum ada soal Pilihan Ganda Part 1. Tambahkan soal di bawah ini untuk mengaktifkan gerbang kelulusan Part 1 sebelum siswa mengunggah Foto & Rekaman di Part 2.
        </div>
    @endif

    {{-- Add Single Question Form --}}
    <form method="POST" action="{{ route($questionStoreRoute, $assignment) }}" class="p-4 rounded-xl border border-gray-200 bg-gray-50 space-y-3">
        @csrf
        <div class="text-xs font-bold text-gray-800 uppercase tracking-wider">+ Tambah Soal Pilihan Ganda Part 1</div>
        <div>
            <textarea name="question_text" rows="2" required placeholder="Tuliskan pertanyaan untuk siswa..."
                      class="w-full text-xs border border-gray-200 rounded-lg p-3 bg-white focus:border-red-400 focus:outline-none"></textarea>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <input type="text" name="option_a" required placeholder="Pilihan A" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white">
            <input type="text" name="option_b" required placeholder="Pilihan B" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white">
            <input type="text" name="option_c" required placeholder="Pilihan C" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white">
            <input type="text" name="option_d" required placeholder="Pilihan D" class="text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white">
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-gray-700">Kunci Jawaban:</label>
                <select name="correct_option" class="text-xs border border-gray-200 rounded-lg px-3 py-1.5 bg-white font-bold">
                    <option value="A">A</option>
                    <option value="B">B</option>
                    <option value="C">C</option>
                    <option value="D">D</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white shadow-xs transition hover:opacity-95"
                    style="background: linear-gradient(135deg, #e63946, #c1121f);">
                Simpan Soal Part 1
            </button>
        </div>
    </form>
</div>
