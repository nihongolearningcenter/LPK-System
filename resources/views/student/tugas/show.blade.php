<x-layouts.student>
<x-slot name="title">{{ $assignment->title }}</x-slot>
<x-slot name="pageTitle">Detail & Pengerjaan Tugas 2 Part</x-slot>

@php
    $hasPart1 = $taskState['has_part1'] ?? $assignment->questions->isNotEmpty();
    $part1Passed = $taskState['part1_passed'] ?? (! $hasPart1);
    $part2Unlocked = $taskState['part2_unlocked'] ?? (! $hasPart1);
    $reqPart1 = \App\Support\LessonProgression::formatScore($part1Required ?? ($requiredScore ?? 70));
    $reqFinal = \App\Support\LessonProgression::formatScore($requiredScore ?? 70);
@endphp

    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Breadcrumb --}}
        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('student.materi.index', ['tab' => 'tugas']) }}" class="hover:text-gray-700 flex items-center gap-1 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke Materi & Tugas
            </a>
            @if($assignment->lesson)
                <span>/</span>
                <a href="{{ route('student.materi.show', $assignment->lesson) }}" class="hover:text-red-600 font-medium">
                    📖 {{ $assignment->lesson->title }}
                </a>
            @endif
            <span>/</span>
            <span class="text-gray-900 font-medium truncate">{{ $assignment->title }}</span>
        </div>

        {{-- Assignment Info Card (Display-Only) --}}
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-sm select-none" oncontextmenu="return false;">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                    {{ $assignment->classRoom?->name ?? 'Kelas' }}
                </span>
                @if($assignment->subject)
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-600">
                    {{ $assignment->subject->name }}
                </span>
                @endif
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800">
                    🎯 Passing Grade: {{ $reqPart1 }} / {{ $assignment->max_score }}
                </span>
                <span class="text-xs text-gray-400">
                    Tenggat: <strong class="text-gray-700">{{ $assignment->due_date ? $assignment->due_date->format('d M Y, H:i') : 'Tanpa batas waktu' }}</strong>
                </span>
            </div>

            <h1 class="text-2xl font-extrabold text-gray-900 mb-3">{{ $assignment->title }}</h1>

            {{-- 2-Part Progress Bar --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 my-4">
                <div class="p-3.5 rounded-2xl border {{ $part1Passed ? 'bg-emerald-50 border-emerald-200' : 'bg-indigo-50 border-indigo-200' }} flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg bg-white shadow-xs font-bold">
                        {{ $part1Passed ? '✅' : '1️⃣' }}
                    </span>
                    <div class="text-xs">
                        <div class="font-bold text-gray-900">Part 1: Pilihan Ganda</div>
                        <div class="text-gray-600">
                            @if(! $hasPart1)
                                Tidak diperlukan — langsung ke Part 2
                            @elseif($part1Passed)
                                Lulus ({{ \App\Support\LessonProgression::formatScore($submission?->part1_score) }} ≥ {{ $reqPart1 }})
                            @elseif($submission?->part1_submitted_at)
                                Nilai {{ \App\Support\LessonProgression::formatScore($submission->part1_score) }} — Wajib ≥ {{ $reqPart1 }}
                            @else
                                Wajib Lulus ≥ {{ $reqPart1 }} untuk buka Part 2
                            @endif
                        </div>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl border {{ $part2Unlocked ? (($submission?->part2_submitted_at) ? 'bg-emerald-50 border-emerald-200' : 'bg-red-50 border-red-200') : 'bg-amber-50/70 border-amber-200' }} flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg bg-white shadow-xs font-bold">
                        {{ ! $part2Unlocked ? '🔒' : (($submission?->part2_submitted_at) ? '✅' : '2️⃣') }}
                    </span>
                    <div class="text-xs">
                        <div class="font-bold text-gray-900">Part 2: Foto & Rekaman Offline</div>
                        <div class="text-gray-600">
                            @if(! $part2Unlocked)
                                Terkunci hingga Part 1 Lulus
                            @elseif($submission?->part2_submitted_at)
                                Bukti Progres Offline Terkirim
                            @else
                                Terbuka — Unggah foto & rekaman progres
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($assignment->description)
            <div class="text-sm text-gray-700 leading-relaxed bg-gray-50 rounded-2xl p-5 mb-4 border border-gray-100 select-none print:hidden">
                {!! nl2br(e($assignment->description)) !!}
            </div>
            @endif

            {{-- Display-Only Attachment Viewer (Tidak Bisa Diunduh Bebas) --}}
            @if($assignment->file_attachment)
                <x-student.protected-display
                    :display="$attachmentDisplay ?? \App\Support\DocumentDisplayHelper::describe($assignment->file_attachment)"
                    :url="route('student.tugas.display', $assignment)"
                    :title="$assignment->title" />
            @endif

            {{-- Nilai Akhir Dari Sensei (Jika Sudah Dinilai) --}}
            @if($submission && $submission->status === 'graded')
                <div class="mt-6 rounded-2xl p-5 {{ ($isPassed ?? false) ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                        <div class="text-xl font-black {{ ($isPassed ?? false) ? 'text-emerald-700' : 'text-red-700' }}">
                            Nilai Akhir Tugas: {{ $submission->score }} / {{ $assignment->max_score }}
                        </div>
                        <span class="text-xs font-bold px-3 py-1 rounded-full {{ ($isPassed ?? false) ? 'bg-emerald-200/80 text-emerald-900' : 'bg-red-200/80 text-red-900' }}">
                            {{ ($isPassed ?? false) ? '✅ Lulus Passing Grade — Materi Berikutnya Terbuka' : '⚠️ Belum Memenuhi Passing Grade (' . $reqFinal . ')' }}
                        </span>
                    </div>
                    @if($submission->feedback)
                    <div class="text-xs text-gray-700 bg-white/80 p-3 rounded-xl mt-2">
                        <strong>Komentar Pengajar:</strong> {{ $submission->feedback }}
                    </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- ─── PART 1: PILIHAN GANDA ─────────────────────────────────────────── --}}
        @if($hasPart1)
        <div class="bg-white rounded-3xl border {{ $part1Passed ? 'border-emerald-200' : 'border-indigo-200' }} p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-gray-100">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $part1Passed ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }}">
                        Part 1 • Kuis Pilihan Ganda
                    </span>
                    <h2 class="text-lg font-extrabold text-gray-900 mt-1">Evaluasi Pemahaman (Standar Kelulusan: {{ $reqPart1 }})</h2>
                    <p class="text-xs text-gray-500">Jawab semua soal pilihan ganda di bawah ini untuk membuka Part 2 (Upload Foto & Rekaman).</p>
                </div>

                @if($submission?->part1_submitted_at)
                <div class="text-right">
                    <div class="text-lg font-black {{ $part1Passed ? 'text-emerald-600' : 'text-red-600' }}">
                        Nilai: {{ \App\Support\LessonProgression::formatScore($submission->part1_score) }}
                    </div>
                    <div class="text-[11px] text-gray-500">
                        Benar {{ $submission->part1_correct_count }}/{{ $submission->part1_total_count }} soal
                    </div>
                </div>
                @endif
            </div>

            <form method="POST" action="{{ route('student.tugas.submit', $assignment) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="part" value="part1">

                @php $prevAnswers = $submission?->part1_answers ?? []; @endphp
                @foreach($assignment->questions as $idx => $q)
                <div class="p-4 sm:p-5 rounded-2xl border border-gray-200 bg-gray-50/60 space-y-3 select-none" oncontextmenu="return false;">
                    <div class="font-semibold text-sm text-gray-900">
                        <span class="text-indigo-600 font-bold mr-1">{{ $idx + 1 }}.</span> {{ $q->question_text }}
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach(['A' => $q->option_a, 'B' => $q->option_b, 'C' => $q->option_c, 'D' => $q->option_d] as $optKey => $optText)
                        @php $checked = old("answers.{$q->id}", $prevAnswers[$q->id] ?? '') === $optKey; @endphp
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition text-xs sm:text-sm
                                      {{ $checked ? 'bg-indigo-50 border-indigo-400 text-indigo-950 font-semibold' : 'bg-white border-gray-200 text-gray-700 hover:border-indigo-300' }}">
                            <input type="radio" name="answers[{{ $q->id }}]" value="{{ $optKey }}" {{ $checked ? 'checked' : '' }} required
                                   class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                            <span><strong class="mr-1">{{ $optKey }}.</strong> {{ $optText }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <div class="text-xs text-gray-500">
                        @if($part1Passed)
                            ✅ Anda sudah lulus Part 1. Part 2 di bawah sudah terbuka!
                        @elseif($submission?->part1_submitted_at)
                            ⚠️ Nilai belum memenuhi {{ $reqPart1 }}. Silakan periksa kembali jawaban Anda dan kirim ulang.
                        @else
                            🔒 Part 2 akan terbuka otomatis setelah Anda mencapai nilai ≥ {{ $reqPart1 }}.
                        @endif
                    </div>
                    <button type="submit"
                            class="px-6 py-3 rounded-xl text-xs font-bold text-white shadow-sm hover:opacity-95 transition"
                            style="background: linear-gradient(135deg, #4361ee, #3a0ca3);">
                        {{ $submission?->part1_submitted_at ? 'Kirim Ulang Jawaban Part 1' : 'Kirim Jawaban Part 1' }}
                    </button>
                </div>
            </form>
        </div>
        @endif

        {{-- ─── PART 2: UPLOAD FOTO & REKAMAN PROGRESS OFFLINE ────────────── --}}
        <div class="rounded-3xl border p-6 sm:p-8 shadow-sm {{ $part2Unlocked ? 'bg-white border-gray-100' : 'bg-amber-50/60 border-amber-200' }}">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b {{ $part2Unlocked ? 'border-gray-100' : 'border-amber-200' }}">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $part2Unlocked ? 'bg-red-100 text-red-700' : 'bg-amber-200 text-amber-900' }}">
                        {{ $part2Unlocked ? 'Part 2 • Pemantauan Progres Offline' : '🔒 Part 2 Terkunci' }}
                    </span>
                    <h2 class="text-lg font-extrabold text-gray-900 mt-1">Upload Foto & Rekaman Latihan Offline</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ $assignment->part2_instruction ?: 'Unggah foto hasil catatan/latihan menulis di buku serta rekaman suara/video membaca materi untuk dipantau sensei secara offline.' }}
                    </p>
                </div>
            </div>

            @if(! $part2Unlocked)
                <div class="p-6 rounded-2xl bg-white/80 border border-amber-200 text-center space-y-2">
                    <div class="text-4xl">🔒</div>
                    <h3 class="text-sm font-bold text-amber-950">Part 2 Masih Terkunci</h3>
                    <p class="text-xs text-amber-800 max-w-md mx-auto">
                        Selesaikan <strong>Part 1 (Pilihan Ganda)</strong> di atas dengan nilai minimal <strong>{{ $reqPart1 }}</strong> untuk membuka unggahan Foto & Rekaman Part 2.
                    </p>
                </div>
            @else
                {{-- Preview Previously Uploaded Part 2 Media --}}
                @if($submission && ($submission->part2_photo || $submission->part2_recording || $submission->part2_submitted_at))
                <div class="mb-6 p-5 rounded-2xl bg-blue-50/70 border border-blue-200 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-900">📥 Bukti Progres Offline Terkirim</span>
                        <span class="text-xs text-blue-700">{{ $submission->part2_submitted_at?->format('d M Y, H:i') }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @if($submission->part2_photo)
                        <div class="bg-white rounded-xl p-3 border border-blue-100">
                            <div class="text-xs font-semibold text-gray-700 mb-2">📷 Foto Hasil Belajar</div>
                            <img src="{{ route('student.tugas.submissionMedia', [$assignment, 'photo']) }}"
                                 alt="Foto Progres Offline"
                                 class="w-full max-h-56 object-contain rounded-lg border border-gray-100">
                        </div>
                        @endif

                        @if($submission->part2_recording)
                        <div class="bg-white rounded-xl p-3 border border-blue-100">
                            <div class="text-xs font-semibold text-gray-700 mb-2">🎙️ Rekaman Suara / Video</div>
                            @php $recExt = strtolower(pathinfo($submission->part2_recording, PATHINFO_EXTENSION)); @endphp
                            @if(in_array($recExt, ['mp4', 'mov', 'webm'], true))
                                <video controls controlsList="nodownload" class="w-full max-h-52 rounded-lg bg-black">
                                    <source src="{{ route('student.tugas.submissionMedia', [$assignment, 'recording']) }}">
                                </video>
                            @else
                                <audio controls controlsList="nodownload" class="w-full">
                                    <source src="{{ route('student.tugas.submissionMedia', [$assignment, 'recording']) }}">
                                </audio>
                            @endif
                        </div>
                        @endif
                    </div>

                    @if($submission->part2_notes)
                    <div class="text-xs text-gray-700 bg-white rounded-xl p-3 border border-blue-100">
                        <strong>Catatan Progres Anda:</strong> {{ $submission->part2_notes }}
                    </div>
                    @endif
                </div>
                @endif

                {{-- Part 2 Upload + Built-in Voice Recorder Form --}}
                <form method="POST"
                      action="{{ route('student.tugas.submit', $assignment) }}"
                      enctype="multipart/form-data"
                      x-data="offlineRecorder()"
                      class="space-y-5">
                    @csrf
                    <input type="hidden" name="part" value="part2">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {{-- Photo Upload --}}
                        <div class="p-4 rounded-2xl border border-gray-200 bg-gray-50/60 space-y-2.5">
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider">
                                📷 Upload Foto Progres Offline
                            </label>
                            <p class="text-[11px] text-gray-500">Foto buku catatan, latihan menulis Kanji/Kana, atau bukti kehadiran belajar offline (JPG/PNG, maks 10MB).</p>
                            <input type="file" name="part2_photo" accept="image/*" capture="environment"
                                   class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                        </div>

                        {{-- Audio/Video Upload + Direct Mic Recording --}}
                        <div class="p-4 rounded-2xl border border-gray-200 bg-gray-50/60 space-y-2.5">
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider">
                                🎙️ Upload / Rekam Suara & Video
                            </label>
                            <p class="text-[11px] text-gray-500">Unggah file audio/video (MP3, WAV, M4A, MP4, WEBM maks 30MB) atau rekam langsung dari browser:</p>
                            <input type="file" x-ref="recordingInput" name="part2_recording" accept="audio/*,video/*"
                                   class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">

                            {{-- Live Audio Recorder Controls --}}
                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <button type="button" x-show="!isRecording" @click="startRecording()"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition">
                                    🎙️ Rekam Suara Langsung
                                </button>
                                <button type="button" x-show="isRecording" x-cloak @click="stopRecording()"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white animate-pulse">
                                    ⏹ Stop Rekam (<span x-text="seconds + 's'"></span>)
                                </button>
                                <span x-show="recordedUrl" x-cloak class="text-[11px] font-semibold text-emerald-700">
                                    ✅ Rekaman siap diunggah!
                                </span>
                            </div>
                            <audio x-show="recordedUrl" x-cloak :src="recordedUrl" controls class="w-full h-9 mt-2"></audio>
                            <p x-show="recError" x-cloak x-text="recError" class="text-[11px] text-red-600"></p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Catatan Progres Offline</label>
                        <textarea name="part2_notes" rows="4"
                                  placeholder="Tuliskan ringkasan latihan offline Anda (misal: durasi latihan membaca, bagian yang masih sulit, dsb.)..."
                                  class="w-full text-sm border border-gray-200 rounded-2xl p-4 focus:outline-none focus:border-red-400">{{ old('part2_notes', $submission?->part2_notes ?? $submission?->answer_text) }}</textarea>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-6 py-3 rounded-xl text-xs font-bold text-white transition hover:opacity-90 shadow-sm"
                                style="background: linear-gradient(135deg, #e63946, #c1121f);">
                            {{ $submission?->part2_submitted_at ? 'Perbarui Foto & Rekaman Part 2' : 'Kirim Part 2 (Foto & Rekaman Offline)' }}
                        </button>
                    </div>
                </form>
            @endif
        </div>

    </div>

<script>
function offlineRecorder() {
    return {
        isRecording: false,
        seconds: 0,
        timer: null,
        mediaRecorder: null,
        chunks: [],
        recordedUrl: null,
        recError: '',
        async startRecording() {
            this.recError = '';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.recError = 'Browser ini belum mendukung rekaman mikrofon langsung. Silakan unggah file audio/video secara manual.';
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.chunks = [];
                this.seconds = 0;
                this.mediaRecorder = new MediaRecorder(stream);
                this.mediaRecorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) this.chunks.push(e.data);
                };
                this.mediaRecorder.onstop = () => {
                    const mime = this.mediaRecorder.mimeType || 'audio/webm';
                    const blob = new Blob(this.chunks, { type: mime });
                    const ext = mime.includes('ogg') ? 'ogg' : 'webm';
                    const file = new File([blob], 'rekaman-progres-' + Date.now() + '.' + ext, { type: mime });
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    this.$refs.recordingInput.files = dt.files;
                    if (this.recordedUrl) URL.revokeObjectURL(this.recordedUrl);
                    this.recordedUrl = URL.createObjectURL(blob);
                    stream.getTracks().forEach(t => t.stop());
                };
                this.mediaRecorder.start();
                this.isRecording = true;
                this.timer = setInterval(() => { this.seconds++; }, 1000);
            } catch (err) {
                this.recError = 'Izin mikrofon ditolak atau tidak tersedia.';
            }
        },
        stopRecording() {
            if (this.timer) clearInterval(this.timer);
            this.isRecording = false;
            if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                this.mediaRecorder.stop();
            }
        }
    };
}
</script>

</x-layouts.student>
