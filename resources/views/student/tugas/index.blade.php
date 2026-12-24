<x-layouts.student>
<x-slot name="title">Tugas Saya</x-slot>
<x-slot name="pageTitle">Materi & Tugas Pembelajaran</x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">📌 Daftar Tugas Pembelajaran</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kerjakan tugas dan penuhi passing grade untuk membuka materi berikutnya</p>
        </div>

        <div class="inline-flex items-center gap-1 p-1 bg-white border border-gray-200 rounded-xl shadow-xs self-start">
            <a href="{{ route('student.materi.index') }}"
               class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100 transition">
                📖 Materi
            </a>
            <a href="{{ route('student.tugas.index') }}"
               class="px-4 py-2 rounded-lg text-xs font-semibold bg-red-600 text-white shadow-xs transition">
                📌 Tugas ({{ isset($assignments) ? $assignments->count() : 0 }})
            </a>
        </div>
    </div>

    @if(isset($assignments) && $assignments->count() > 0)
    <div class="space-y-4">
        @foreach($assignments as $task)
        @php
            $tState = $taskStates[$task->id] ?? ['is_unlocked' => true, 'lock_reason' => null, 'required_score' => 70, 'submission' => $task->submissions->first(), 'is_passed' => false];
            $submission = $tState['submission'];
            $reqScore = \App\Support\LessonProgression::formatScore($tState['required_score']);
            $isOverdue = $task->due_date && now()->isAfter($task->due_date);
        @endphp
        <div class="rounded-3xl border p-6 shadow-sm transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 {{ $tState['is_unlocked'] ? 'bg-white border-gray-100 hover:shadow-md' : 'bg-amber-50/50 border-amber-200' }}">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                        {{ $task->classRoom?->name ?? 'Kelas' }}
                    </span>
                    @if($task->lesson)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                            📖 {{ $task->lesson->title }}
                        </span>
                    @endif
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800">
                        🎯 Passing Grade: {{ $reqScore }}
                    </span>
                    @if($tState['has_part1'] ?? false)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($tState['part1_passed'] ?? false) ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">
                            {{ ($tState['part1_passed'] ?? false) ? '✅ Part 1 PG Lulus' : '1️⃣ Part 1 PG' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($tState['part2_unlocked'] ?? false) ? (($tState['part2_submitted'] ?? false) ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700') : 'bg-amber-100 text-amber-800' }}">
                            {{ ! ($tState['part2_unlocked'] ?? false) ? '🔒 Part 2 Foto/Rekaman' : (($tState['part2_submitted'] ?? false) ? '✅ Part 2 Terkirim' : '2️⃣ Part 2 Terbuka') }}
                        </span>
                    @endif
                    @if(! $tState['is_unlocked'])
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-200 text-amber-900">
                            🔒 Terkunci
                        </span>
                    @elseif($submission)
                        @if($submission->status === 'graded')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tState['is_passed'] ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $tState['is_passed'] ? '✅ Lulus: ' . $submission->score . '/' . $task->max_score : '⚠️ Nilai: ' . $submission->score . ' (Belum Lulus)' }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                📥 Sudah Dikumpul
                            </span>
                        @endif
                    @elseif($isOverdue)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                            ⚠️ Lewat Tenggat
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                            ⏳ Belum Dikumpul
                        </span>
                    @endif
                </div>

                <h3 class="text-base font-bold text-gray-900 mb-1 truncate">{{ $task->title }}</h3>
                @if(! $tState['is_unlocked'])
                    <p class="text-xs text-amber-800">{{ $tState['lock_reason'] }}</p>
                @else
                    <div class="flex flex-wrap items-center gap-3 text-xs text-gray-400">
                        <span>Tenggat: <strong class="text-gray-600">{{ $task->due_date ? $task->due_date->format('d M Y, H:i') : 'Tanpa batas waktu' }}</strong></span>
                        <span>•</span>
                        <span>Maksimal Nilai: <strong class="text-gray-600">{{ $task->max_score }}</strong></span>
                    </div>
                @endif
            </div>

            <div>
                @if($tState['is_unlocked'])
                <a href="{{ route('student.tugas.show', $task) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white transition hover:opacity-95 shadow-sm"
                   style="background: {{ $submission ? '#4b5563' : '#e63946' }};">
                    {{ $submission ? 'Lihat Tugas →' : 'Kerjakan & Kumpul →' }}
                </a>
                @else
                <span class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-amber-900 bg-amber-100 border border-amber-200">
                    🔒 Terkunci
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="bg-white rounded-3xl border border-gray-100 p-12 text-center text-gray-400">
        <div class="text-5xl mb-3">🎉</div>
        <h3 class="font-bold text-gray-800 text-base mb-1">Tidak Ada Tugas Tertunda</h3>
        <p class="text-xs text-gray-400">Semua tugas kelas telah Anda selesaikan atau belum ada tugas baru dari pengajar.</p>
    </div>
    @endif

</x-layouts.student>
