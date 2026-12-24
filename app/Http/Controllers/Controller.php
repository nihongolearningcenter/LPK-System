<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Serve or download a file stored in the public disk directly through Laravel
     * so attachments still work even when public/storage symlink is unavailable.
     */
    protected function servePublicStorageFile(?string $relativePath, ?string $preferredName = null, bool $download = false)
    {
        $disk = Storage::disk('public');

        if (!$relativePath || !$disk->exists($relativePath)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        $ext = pathinfo($relativePath, PATHINFO_EXTENSION);
        $slug = $preferredName ? Str::slug($preferredName) : '';
        $baseName = $slug !== '' ? $slug : pathinfo($relativePath, PATHINFO_FILENAME);
        $fileName = $baseName . ($ext ? '.' . $ext : '');

        if ($download) {
            return $disk->download($relativePath, $fileName);
        }

        return $disk->response($relativePath, $fileName, [], 'inline');
    }

    /**
     * Serve an uploaded file strictly inline (never as an attachment download) with
     * no-store cache headers so student materials/tasks cannot be freely downloaded.
     */
    protected function serveProtectedInlineFile(?string $relativePath, ?string $preferredName = null)
    {
        $disk = Storage::disk('public');

        if (!$relativePath || !$disk->exists($relativePath)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        $ext = pathinfo($relativePath, PATHINFO_EXTENSION);
        $slug = $preferredName ? Str::slug($preferredName) : '';
        $baseName = $slug !== '' ? $slug : pathinfo($relativePath, PATHINFO_FILENAME);
        $fileName = $baseName . ($ext ? '.' . $ext : '');

        return $disk->response($relativePath, $fileName, [
            'Cache-Control'          => 'no-store, no-cache, must-revalidate, private',
            'Pragma'                 => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
