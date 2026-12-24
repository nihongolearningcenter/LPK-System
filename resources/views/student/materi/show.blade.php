<x-layouts.student>
<x-slot name="title">{{ $lesson->title }}</x-slot>
<x-slot name="pageTitle">Materi Pembelajaran</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Breadcrumb --}}
        <div class="flex items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('student.materi.index') }}" class="hover:text-gray-700 flex items-center gap-1 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke Materi
            </a>
            <span>/</span>
            <span class="text-gray-900 font-medium truncate">{{ $lesson->title }}</span>
        </div>

        {{-- Lesson Header --}}
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center gap-2 mb-3">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-600">
                    {{ $lesson->subject?->name ?? 'Bahasa Jepang' }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                    {{ ucfirst($lesson->type) }}
                </span>
                @if($lesson->duration_minutes)
                <span class="text-xs text-gray-400">⏱️ {{ $lesson->duration_minutes }} Menit</span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-2">{{ $lesson->title }}</h1>
            @if($lesson->description)
            <p class="text-sm text-gray-500 leading-relaxed">{{ $lesson->description }}</p>
            @endif

            {{-- Link Meet / Kelas Live --}}
            @if($lesson->meeting_link)
            <div class="mt-6 p-4 sm:p-5 rounded-2xl bg-blue-50 border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xl flex-shrink-0">
                        🎥
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-blue-950">Sesi Live / Meeting Kelas</div>
                        <div class="text-xs text-blue-700 truncate">Klik tombol di samping untuk bergabung ke kelas online bersama sensei</div>
                    </div>
                </div>
                <a href="{{ $lesson->meeting_link }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-xs transition flex-shrink-0">
                    Gabung Link Meet ↗
                </a>
            </div>
            @endif

            {{-- Video embed (Display Only) --}}
            @if($lesson->video_url)
            <div class="mt-6 space-y-2.5 select-none" oncontextmenu="return false;">
                @if($lesson->embed_video_url)
                <div class="aspect-video rounded-2xl overflow-hidden bg-black shadow-md">
                    <iframe src="{{ $lesson->embed_video_url }}"
                            class="w-full h-full"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen></iframe>
                </div>
                <div class="text-[11px] text-gray-400 flex items-center justify-between">
                    <span>🎬 Video diputar langsung di portal kelas</span>
                    <span>🔒 Display Only — {{ auth()->user()->email }}</span>
                </div>
                @else
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    Tautan video hanya dapat diputar melalui pemutar kelas jika format embed YouTube/Vimeo tersedia.
                </div>
                @endif
            </div>
            @endif

            {{-- File attachment display-only (no download) --}}
            @if($lesson->file_attachment)
                <x-student.protected-display
                    :display="$attachmentDisplay ?? \App\Support\DocumentDisplayHelper::describe($lesson->file_attachment)"
                    :url="route('student.materi.download', $lesson)"
                    :title="$lesson->title" />
            @endif

            {{-- Text / HTML Content (Display Only) --}}
            @if($lesson->content)
            <div class="mt-8 pt-6 border-t border-gray-100 prose prose-red max-w-none text-gray-700 leading-relaxed select-none print:hidden"
                 oncontextmenu="return false;">
                {!! nl2br(e($lesson->content)) !!}
            </div>
            @endif
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('student.materi.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 transition">
                ← Kembali ke Materi & Tugas
            </a>
            <a href="{{ route('student.kosakata.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white transition hover:opacity-90 shadow-sm" style="background:#e63946;">
                Pelajari Kotoba 言葉 →
            </a>
        </div>

        {{-- Linked Tugas Evaluasi Materi --}}
        @php $lessonTasks = $lessonState['tasks'] ?? collect(); @endphp
        @if($lessonTasks->isNotEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-bold text-gray-900">📌 Tugas Evaluasi Materi</h2>
                <p class="text-xs text-gray-500 mt-0.5">Kumpulkan tugas di bawah ini dan penuhi passing grade untuk membuka materi berikutnya.</p>
            </div>

            @foreach($lessonTasks as $tState)
                @php
                    $task = $tState['assignment'];
                    $sub = $tState['submission'];
                    $reqFormatted = \App\Support\LessonProgression::formatScore($tState['required_score']);
                @endphp
                <div class="rounded-2xl border {{ $tState['passed'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-gray-50/60' }} p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                    🎯 Passing Grade: {{ $reqFormatted }} / {{ $task->max_score }}
                                </span>
                                @if($tState['passed'])
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                                        ✅ Lulus (Nilai: {{ $tState['score'] }})
                                    </span>
                                @elseif($tState['graded'])
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-red-100 text-red-700">
                                        ⚠️ Nilai {{ $tState['score'] }} (Belum Memenuhi {{ $reqFormatted }})
                                    </span>
                                @elseif($sub)
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700">
                                        📥 Sudah Dikumpul (Menunggu Penilaian)
                                    </span>
                                @else
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-yellow-100 text-yellow-800">
                                        ⏳ Belum Dikumpul
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-base font-bold text-gray-900">{{ $task->title }}</h3>
                            @if($task->description)
                                <p class="text-xs text-gray-600 mt-1">{{ $task->description }}</p>
                            @endif
                        </div>
                        <a href="{{ route('student.tugas.show', $task) }}"
                           class="px-4 py-2 rounded-xl text-xs font-bold text-white shadow-xs transition hover:opacity-95 self-start flex-shrink-0"
                           style="background: linear-gradient(135deg, #e63946, #c1121f);">
                            Kerjakan Tugas (Part 1 & 2) →
                        </a>
                    </div>

                    @if(! $task->questions()->exists())
                    <form method="POST" action="{{ route('student.tugas.submit', $task) }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-gray-200/70">
                        @csrf
                        <input type="hidden" name="from_lesson" value="1">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan Progres Offline</label>
                            <textarea name="part2_notes" rows="2" placeholder="Tulis jawaban atau catatan progres belajar offline..."
                                      class="w-full text-sm border border-gray-200 rounded-xl p-3 bg-white focus:outline-none focus:border-red-400">{{ old('part2_notes', $sub?->part2_notes ?? $sub?->answer_text) }}</textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">📷 Foto Progres (Opsional)</label>
                                <input type="file" name="part2_photo" accept="image/*"
                                       class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">🎙️ Rekaman Audio/Video (Opsional)</label>
                                <input type="file" name="part2_recording" accept="audio/*,video/*"
                                       class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-xs hover:opacity-95 transition"
                                    style="background: linear-gradient(135deg, #e63946, #c1121f);">
                                {{ $sub ? 'Perbarui Bukti Progres' : 'Kumpul Bukti Progres' }}
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
            @endforeach
        </div>
        @endif

    </div>

</x-layouts.student>
