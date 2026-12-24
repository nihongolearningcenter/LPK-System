<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class DocumentDisplayHelper
{
    /**
     * Inspect an uploaded attachment in the public storage disk and prepare
     * safe display-only metadata (plus extracted text paragraphs for DOCX/TXT/CSV)
     * so students can view materials/assignments inline without downloading.
     *
     * @return array{
     *   exists: bool,
     *   kind: string,
     *   ext: string,
     *   filename: string,
     *   paragraphs: array<int, string>
     * }
     */
    public static function describe(?string $relativePath): array
    {
        if (! $relativePath || ! Storage::disk('public')->exists($relativePath)) {
            return [
                'exists'     => false,
                'kind'       => 'missing',
                'ext'        => '',
                'filename'   => '',
                'paragraphs' => [],
            ];
        }

        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $filename = basename($relativePath);
        $fullPath = Storage::disk('public')->path($relativePath);

        if ($ext === 'pdf') {
            $kind = 'pdf';
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
            $kind = 'image';
        } elseif (in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'aac'], true)) {
            $kind = 'audio';
        } elseif (in_array($ext, ['mp4', 'webm', 'mov'], true)) {
            $kind = 'video';
        } elseif ($ext === 'docx') {
            $kind = 'document_text';
        } elseif (in_array($ext, ['txt', 'csv', 'md', 'log'], true)) {
            $kind = 'document_text';
        } else {
            $kind = 'other';
        }

        $paragraphs = [];
        if ($kind === 'document_text') {
            $paragraphs = $ext === 'docx'
                ? self::extractDocxParagraphs($fullPath)
                : self::extractPlainTextLines($fullPath);
        }

        return [
            'exists'     => true,
            'kind'       => $kind,
            'ext'        => $ext,
            'filename'   => $filename,
            'paragraphs' => $paragraphs,
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function extractDocxParagraphs(string $fullPath): array
    {
        if (! class_exists(\ZipArchive::class) || ! is_file($fullPath)) {
            return [];
        }

        $zip = new \ZipArchive();
        if ($zip->open($fullPath) !== true) {
            return [];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! $xml) {
            return [];
        }

        $dom = new \DOMDocument();
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded) {
            return [];
        }

        $paragraphs = [];
        foreach ($dom->getElementsByTagName('p') as $pNode) {
            $text = trim(preg_replace('/\s+/', ' ', $pNode->textContent ?? '') ?? '');
            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        return array_slice($paragraphs, 0, 500);
    }

    /**
     * @return array<int, string>
     */
    private static function extractPlainTextLines(string $fullPath): array
    {
        if (! is_file($fullPath)) {
            return [];
        }

        $content = @file_get_contents($fullPath);
        if ($content === false) {
            return [];
        }

        $lines = preg_split("/\r\n|\r|\n/", $content) ?: [];
        $trimmed = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));

        return array_slice($trimmed, 0, 500);
    }
}
