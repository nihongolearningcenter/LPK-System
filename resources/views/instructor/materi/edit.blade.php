<x-layouts.instructor>
<x-slot name="title">Edit Materi</x-slot>
<x-slot name="pageTitle">Edit Materi Pembelajaran</x-slot>

    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Edit Materi: {{ $lesson->title }}</h1>
                <p class="text-sm text-gray-500 mt-0.5">Perbarui isi materi atau berkas lampiran pembelajaran</p>
            </div>
            <a href="{{ route('instructor.materi.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                ← Kembali
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <form method="POST" action="{{ route('instructor.materi.update', $lesson) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Judul --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                        Judul Materi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title', $lesson->title) }}" required
                           class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none @error('title') border-red-400 @enderror">
                    @error('title')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Mapel & Kelas --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Mata Pelajaran <span class="text-red-500">*</span>
                        </label>
                        <select name="subject_id" required
                                class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                            @foreach($subjects as $s)
                                <option value="{{ $s->id }}" {{ old('subject_id', $lesson->subject_id) == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }} ({{ $s->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Kelas Khusus
                        </label>
                        <select name="class_id"
                                class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                            <option value="">-- Semua Kelas --</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" {{ old('class_id', $lesson->class_id) == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}{{ $c->program ? ' — ' . $c->program->name : '' }}{{ $c->code ? ' (' . $c->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Tipe, Urutan, Passing Grade & Durasi --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Tipe Konten <span class="text-red-500">*</span>
                        </label>
                        <select name="type" required
                                class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                            <option value="text" {{ old('type', $lesson->type) === 'text' ? 'selected' : '' }}>Artikel / Bacaan Teks</option>
                            <option value="video" {{ old('type', $lesson->type) === 'video' ? 'selected' : '' }}>Video Pembelajaran</option>
                            <option value="mixed" {{ old('type', $lesson->type) === 'mixed' ? 'selected' : '' }}>Campuran (Teks + Video + Berkas)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Durasi (Menit)
                        </label>
                        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $lesson->duration_minutes) }}" min="1"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Urutan Bab
                        </label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $lesson->sort_order ?? 0) }}" min="0"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Passing Grade (0-100)
                        </label>
                        <input type="number" name="passing_grade" value="{{ old('passing_grade', $lesson->passing_grade) }}" min="0" max="100" placeholder="Misal: 75"
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                    </div>
                </div>

                {{-- Video URL & Link Meet --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Tautan Video YouTube (Opsional)
                        </label>
                        <input type="url" name="video_url" value="{{ old('video_url', $lesson->video_url) }}"
                               placeholder="https://www.youtube.com/watch?v=..."
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                            Link Meet / Kelas Live (Google Meet / Zoom)
                        </label>
                        <input type="url" name="meeting_link" value="{{ old('meeting_link', $lesson->meeting_link) }}"
                               placeholder="https://meet.google.com/..."
                               class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">
                    </div>
                </div>

                {{-- Deskripsi Singkat --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                        Deskripsi Singkat
                    </label>
                    <textarea name="description" rows="2"
                              class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none">{{ old('description', $lesson->description) }}</textarea>
                </div>

                {{-- Isi Materi Lengkap --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                        Konten Materi Lengkap
                    </label>
                    <textarea name="content" rows="8"
                              class="w-full text-sm border border-gray-200 rounded-xl px-4 py-2.5 focus:border-red-400 focus:outline-none font-mono text-xs">{{ old('content', $lesson->content) }}</textarea>
                </div>

                {{-- Berkas Lampiran --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                        Berkas Lampiran
                    </label>
                    @if($lesson->file_attachment)
                        <div class="mb-2 p-2.5 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between text-xs">
                            <span class="text-gray-700">📎 File tersimpan: {{ basename($lesson->file_attachment) }}</span>
                            <a href="{{ route('instructor.materi.download', ['materi' => $lesson, 'download' => 1]) }}" class="text-blue-600 hover:underline">Unduh</a>
                        </div>
                    @endif
                    <input type="file" name="file_attachment"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                </div>

                {{-- Status Terbit & Kunci --}}
                <div class="space-y-3">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="is_locked" value="1" {{ old('is_locked', $lesson->is_locked) ? 'checked' : '' }}
                               class="rounded text-amber-600 focus:ring-amber-400 w-4 h-4">
                        <span class="text-sm text-gray-700 font-medium">🔒 Kunci materi ini — baru terbuka setelah siswa memenuhi passing grade materi sebelumnya</span>
                    </label>

                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" {{ old('is_published', $lesson->is_published) ? 'checked' : '' }}
                               class="rounded text-red-600 focus:ring-red-400 w-4 h-4">
                        <span class="text-sm text-gray-700 font-medium">Terbitkan materi</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('instructor.materi.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-600 hover:text-gray-800">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-95 transition"
                            style="background: linear-gradient(135deg, #e63946, #c1121f);">
                        💾 Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-layouts.instructor>

