@props([
    'display',
    'url',
    'title' => 'Materi Pembelajaran',
])

@php
    $kind = $display['kind'] ?? 'missing';
    $filename = $display['filename'] ?? '';
    $paragraphs = $display['paragraphs'] ?? [];
    $watermarkText = 'LPK NIHONGO • DISPLAY ONLY • ' . (auth()->user()?->name ?? 'Siswa') . ' (' . (auth()->user()?->email ?? '') . ')';
@endphp

@if($display['exists'] ?? false)
<div class="mt-6 rounded-2xl border border-gray-200 bg-gray-50 overflow-hidden select-none print:hidden"
     oncontextmenu="return false;"
     ondragstart="return false;">
    {{-- Header --}}
    <div class="px-4 py-3 bg-gray-900 text-white flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="text-lg flex-shrink-0">👁️</span>
            <div class="min-w-0">
                <div class="text-xs font-bold tracking-wide uppercase text-red-300">Mode Tampilan Kelas (Display Only)</div>
                <div class="text-xs text-gray-300 truncate">{{ $title }}</div>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-amber-200 border border-white/15">
            🔒 Dilarang mengunduh / menyebarluaskan di luar kelas
        </span>
    </div>

    {{-- Protected Content Area --}}
    <div class="relative bg-white p-4 sm:p-5">
        @if($kind === 'pdf')
            <div class="relative rounded-xl overflow-hidden border border-gray-200 bg-gray-100">
                <iframe src="{{ $url }}#toolbar=0&navpanes=0&scrollbar=1"
                        title="{{ $title }}"
                        class="w-full h-[540px] sm:h-[640px] bg-white"
                        style="border:0;"></iframe>
                <div class="px-3 py-1.5 bg-gray-900/90 text-[11px] text-gray-200 flex items-center justify-between">
                    <span>Dokumen PDF ditampilkan langsung di portal kelas</span>
                    <span class="font-semibold text-amber-300">{{ auth()->user()?->email }}</span>
                </div>
            </div>
        @elseif($kind === 'image')
            <div class="relative rounded-xl overflow-hidden border border-gray-200 bg-gray-900/5 flex justify-center p-2">
                <img src="{{ $url }}"
                     alt="{{ $title }}"
                     draggable="false"
                     oncontextmenu="return false;"
                     class="max-h-[600px] w-auto object-contain rounded-lg pointer-events-none select-none">
                <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-lg bg-black/65 text-white text-[10px] font-medium pointer-events-none">
                    {{ $watermarkText }}
                </div>
            </div>
        @elseif($kind === 'audio')
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs font-semibold text-gray-700 mb-2">🔊 Audio Pembelajaran (Putar Langsung)</div>
                <audio controls controlsList="nodownload noplaybackrate" oncontextmenu="return false;" class="w-full">
                    <source src="{{ $url }}">
                    Browser Anda tidak mendukung pemutar audio.
                </audio>
            </div>
        @elseif($kind === 'video')
            <div class="rounded-xl overflow-hidden border border-gray-200 bg-black">
                <video controls controlsList="nodownload" disablePictureInPicture oncontextmenu="return false;" class="w-full max-h-[520px]">
                    <source src="{{ $url }}">
                    Browser Anda tidak mendukung pemutar video.
                </video>
            </div>
        @elseif($kind === 'document_text')
            <div class="relative rounded-xl border border-gray-200 bg-white p-5 sm:p-6 max-h-[560px] overflow-y-auto space-y-3 text-sm text-gray-800 leading-relaxed select-none">
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100 pb-2 mb-3 flex items-center justify-between">
                    <span>📄 Tampilan Dokumen: {{ strtoupper($display['ext'] ?? 'DOC') }}</span>
                    <span>{{ auth()->user()?->name }}</span>
                </div>
                @forelse($paragraphs as $p)
                    <p class="whitespace-pre-line">{{ $p }}</p>
                @empty
                    <p class="text-gray-500 italic">Dokumen kosong atau tidak berisi teks yang dapat ditampilkan.</p>
                @endforelse
            </div>
        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                📄 Lampiran <strong>{{ $filename }}</strong> hanya tersedia dalam mode tampilan portal kelas. Hubungi sensei jika membutuhkan format PDF/gambar agar tampil langsung di layar.
            </div>
        @endif
    </div>
</div>
@endif
