<x-layouts.student>
<x-slot name="title">Materi & Tugas</x-slot>
<x-slot name="pageTitle">Materi & Tugas Pembelajaran</x-slot>

    <div x-data="{ tab: @js(($activeTab ?? 'materi') === 'tugas' ? 'tugas' : 'materi') }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900">📖 Materi & Tugas Pembelajaran</h1>
                <p class="text-sm text-gray-500 mt-0.5">Pelajari materi secara bertahap dan penuhi nilai passing grade tugas untuk membuka materi selanjutnya.</p>
            </div>

            {{-- Tab Switcher --}}
            <div class="inline-flex items-center gap-1 p-1 bg-white border border-gray-200 rounded-xl shadow-xs self-start">
                <button type="button" @click="tab = 'materi'"
                        :class="tab === 'materi' ? 'bg-red-600 text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-4 py-2 rounded-lg text-xs font-semibold transition">
                    📖 Materi ({{ isset($lessons) ? $lessons->count() : 0 }})
                </button>
                <button type="button" @click="tab = 'tugas'"
                        :class="tab === 'tugas' ? 'bg-red-600 text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-4 py-2 rounded-lg text-xs font-semibold transition">
                    📌 Tugas ({{ isset($allTasks) ? $allTasks->count() : 0 }})
                </button>
            </div>
        </div>

        {{-- TAB MATERI --}}
        <div x-show="tab === 'materi'" x-cloak>
            @if(isset($lessons) && $lessons->count() > 0)
                @foreach($lessons->groupBy('subject.name') as $subjectName => $subjectLessons)
                <div class="mb-7">
                    <div class="flex items-center gap-2 mb-3">
                        <h2 class="font-semibold text-gray-800">{{ $subjectName ?? 'Materi Umum' }}</h2>
                        <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">{{ $subjectLessons->count() }} materi</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($subjectLessons as $lesson)
                        @php
                            $state = $lessonStates[$lesson->id] ?? [
                                'sequence' => 1,
                                'is_unlocked' => true,
                                'is_completed' => false,
                                'lock_reason' => null,
                                'required_score' => $lesson->passing_grade ?? 70,
                                'current_score' => null,
                                'tasks' => collect(),
                            ];
                            $isUnlocked = $state['is_unlocked'];
                            $isCompleted = $state['is_completed'];
                            $tasks = $state['tasks'];
                            $reqFormatted = \App\Support\LessonProgression::formatScore($state['required_score']);
                        @endphp

                        @if($isUnlocked)
                        <a href="{{ route('student.materi.show', $lesson) }}"
                           class="block bg-white rounded-2xl border {{ $isCompleted ? 'border-emerald-200' : 'border-gray-100' }} p-5 hover:shadow-md hover:border-red-200 transition group">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl {{ $isCompleted ? 'bg-emerald-50' : 'bg-red-50' }} flex-shrink-0">
                                    {{ $isCompleted ? '✅' : ($lesson->type === 'video' ? '🎬' : '📖') }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">
                                            Bab #{{ $state['sequence'] }}
                                        </span>
                                        @if($isCompleted)
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                                                ✓ Lulus Tugas
                                            </span>
                                        @else
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">
                                                🔓 Terbuka
                                            </span>
                                        @endif
                                    </div>

                                    <div class="font-semibold text-gray-900 group-hover:text-red-600 transition mb-1">{{ $lesson->title }}</div>
                                    <p class="text-xs text-gray-400 line-clamp-2">{{ $lesson->description ?? 'Tidak ada deskripsi' }}</p>

                                    <div class="flex flex-wrap items-center gap-2.5 mt-3 text-xs">
                                        @if($lesson->duration_minutes)
                                        <span class="text-gray-400">⏱️ {{ $lesson->duration_minutes }} menit</span>
                                        @endif
                                        @if($lesson->meeting_link)
                                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">
                                            🎥 Ada Link Meet
                                        </span>
                                        @endif
                                        @if($tasks->isNotEmpty())
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                                            📌 {{ $tasks->count() }} Tugas • Target ≥ {{ $reqFormatted }}
                                        </span>
                                        @elseif($lesson->passing_grade !== null)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                                            🎯 Passing Grade: {{ $reqFormatted }}
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                        @else
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5 opacity-90 cursor-not-allowed select-none">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl bg-amber-100 text-amber-700 flex-shrink-0">
                                    🔒
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white text-gray-600 border border-gray-200">
                                            Bab #{{ $state['sequence'] }}
                                        </span>
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-200 text-amber-900">
                                            🔒 Terkunci
                                        </span>
                                    </div>
                                    <div class="font-semibold text-gray-700 mb-1">{{ $lesson->title }}</div>
                                    <p class="text-xs text-amber-800 leading-relaxed">
                                        {{ $state['lock_reason'] ?? 'Selesaikan materi dan tugas sebelumnya dengan nilai memenuhi passing grade untuk membuka materi ini.' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
                @endforeach
            @else
                {{-- Empty State / Demo Materi --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    @php
                    $demoMateri = [
                        ['icon' => '🔤', 'title' => 'Hiragana & Katakana 【ひらがな、カタカナ】', 'type' => 'Materi + Flashcard', 'durasi' => '30 menit', 'link' => route('student.hiragana-katakana')],
                        ['icon' => '🈳', 'title' => 'Kanji (漢字) Dasar JLPT N5', 'type' => 'Materi + Flashcard', 'durasi' => '45 menit', 'link' => route('student.kanji')],
                        ['icon' => '📝', 'title' => 'Kotoba 言葉 (Kosakata)', 'type' => 'Materi + Flashcard', 'durasi' => '20 menit', 'link' => route('student.kosakata.index')],
                        ['icon' => '🎯', 'title' => 'Latihan JLPT', 'type' => 'Latihan', 'durasi' => '60 menit', 'link' => route('student.jlpt.index')],
                    ];
                    @endphp
                    @foreach($demoMateri as $m)
                    <a href="{{ $m['link'] }}"
                       class="block bg-white rounded-2xl border border-gray-100 p-5 hover:shadow-md hover:border-red-100 transition group">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl bg-red-50 flex-shrink-0">{{ $m['icon'] }}</div>
                            <div>
                                <div class="font-semibold text-gray-900 group-hover:text-red-600 transition">{{ $m['title'] }}</div>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="text-xs text-gray-400">⏱️ {{ $m['durasi'] }}</span>
                                    <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">{{ $m['type'] }}</span>
                                </div>
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>

                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-6 text-center">
                    <div class="text-4xl mb-3">📚</div>
                    <h3 class="font-semibold text-gray-900 mb-1">Belum Ada Materi Kelas</h3>
                    <p class="text-sm text-gray-500">Materi kelas akan tersedia setelah Anda terdaftar di kelas aktif. Gunakan modul di atas untuk mulai belajar!</p>
                </div>
            @endif
        </div>

        {{-- TAB TUGAS --}}
        <div x-show="tab === 'tugas'" x-cloak>
            @if(isset($allTasks) && $allTasks->count() > 0)
            <div class="space-y-4">
                @foreach($allTasks as $task)
                @php
                    $tState = $taskStates[$task->id] ?? ['is_unlocked' => true, 'lock_reason' => null, 'required_score' => 70, 'submission' => null, 'is_passed' => false];
                    $sub = $tState['submission'];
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
                            @elseif($sub && $sub->status === 'graded')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tState['is_passed'] ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $tState['is_passed'] ? '✅ Lulus: ' . $sub->score : '⚠️ Nilai: ' . $sub->score . ' (Belum Lulus)' }}
                                </span>
                            @elseif($sub)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                    📥 Menunggu Penilaian
                                </span>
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
                            <span>Maks Nilai: <strong class="text-gray-600">{{ $task->max_score }}</strong></span>
                        </div>
                        @endif
                    </div>

                    <div>
                        @if($tState['is_unlocked'])
                        <a href="{{ route('student.tugas.show', $task) }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white transition hover:opacity-95 shadow-sm"
                           style="background: {{ $sub ? '#4b5563' : '#e63946' }};">
                            {{ $sub ? 'Lihat Tugas →' : 'Kerjakan & Kumpul →' }}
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
                <h3 class="font-bold text-gray-800 text-base mb-1">Belum Ada Tugas</h3>
                <p class="text-xs text-gray-400">Semua tugas kelas telah Anda selesaikan atau belum ada tugas baru dari pengajar.</p>
            </div>
            @endif
        </div>
    </div>

</x-layouts.student>
