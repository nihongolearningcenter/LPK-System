<x-layouts.instructor>
<x-slot name="title">{{ $lesson->title }}</x-slot>
<x-slot name="pageTitle">Detail Materi Pembelajaran</x-slot>

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('instructor.materi.index') }}" class="text-xs text-indigo-600 hover:underline">← Semua Materi</a>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mt-1">{{ $lesson->title }}</h1>
            <p class="text-sm text-gray-500">
                Mapel: <strong class="text-gray-800">{{ $lesson->subject?->name ?? 'Umum' }}</strong>
                @if($lesson->classRoom) | Kelas: {{ $lesson->classRoom->name }} @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('instructor.materi.edit', $lesson) }}"
               class="px-4 py-2 text-sm font-semibold text-white rounded-xl shadow-sm hover:opacity-95"
               style="background: linear-gradient(135deg, #e63946, #c1121f);">
                ✏️ Edit Materi
            </a>
        </div>
    </div>

    {{-- Content --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 space-y-6">
        @if($lesson->meeting_link)
            <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-2xl flex-shrink-0">🎥</span>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-blue-950">Link Meet / Kelas Live</div>
                        <div class="text-xs text-blue-700 truncate">{{ $lesson->meeting_link }}</div>
                    </div>
                </div>
                <a href="{{ $lesson->meeting_link }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition flex-shrink-0">
                    Buka Ruang Meet ↗
                </a>
            </div>
        @endif

        @if($lesson->video_url)
            <div class="space-y-2.5">
                @if($lesson->embed_video_url)
                <div class="aspect-video rounded-xl overflow-hidden bg-black shadow-md">
                    <iframe src="{{ $lesson->embed_video_url }}"
                            class="w-full h-full"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen></iframe>
                </div>
                @endif
                <div class="flex items-center justify-end">
                    <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 transition">
                        ▶ Buka Video di Tab Baru ↗
                    </a>
                </div>
            </div>
        @endif

        @if($lesson->description)
            <div class="p-4 bg-gray-50 rounded-xl text-sm text-gray-700 italic border-l-4 border-red-500">
                {{ $lesson->description }}
            </div>
        @endif

        @if($lesson->content)
            <div class="prose max-w-none text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                {{ $lesson->content }}
            </div>
        @endif

        @if($lesson->file_attachment)
            <div class="p-4 bg-red-50/60 border border-red-100 rounded-xl flex items-center justify-between text-xs">
                <div class="flex items-center gap-2 text-red-900 font-semibold">
                    <span>📎</span> Berkas Lampiran: {{ basename($lesson->file_attachment) }}
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('instructor.materi.download', $lesson) }}" target="_blank" rel="noopener"
                       class="px-3 py-1.5 bg-white border border-red-200 text-red-700 rounded-lg font-bold hover:bg-red-50">
                        Buka
                    </a>
                    <a href="{{ route('instructor.materi.download', ['materi' => $lesson, 'download' => 1]) }}"
                       class="px-3 py-1.5 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700">
                        Unduh Berkas
                    </a>
                </div>
            </div>
        @endif
    </div>

</x-layouts.instructor>

