<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class ImageProxyController extends Controller
{
    /**
     * Serve a public-storage image without requiring the storage symlink.
     *
     * Security rules:
     *   - Only files under explicitly whitelisted directory prefixes are served.
     *   - Path-traversal sequences are rejected before any filesystem access.
     *   - Only image MIME types are allowed (checked against real file bytes).
     *
     * Usage in Blade: url('img/' . $question->image_path)
     * Route: GET /img/{path}  (where 'path' is a wildcard that matches slashes)
     */
    public function serve(string $path)
    {
        // 1. Normalise: remove leading slashes and collapse ".." traversal attempts.
        $path = ltrim($path, '/');

        // Block any traversal attempt before touching the filesystem.
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            abort(400);
        }

        // 2. Whitelist: only serve from known, safe directories.
        $allowedPrefixes = ['quizzes/', 'subjects/', 'questions/'];
        $allowed = false;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $allowed = true;
                break;
            }
        }
        abort_unless($allowed, 403);

        // 3. File must exist.
        abort_unless(Storage::disk('public')->exists($path), 404);

        // 4. MIME type must be an image (checked from actual file bytes, not extension).
        $fullPath = Storage::disk('public')->path($path);
        $mimeType = mime_content_type($fullPath);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        abort_unless(in_array($mimeType, $allowedMimes, true), 403);

        // 5. Stream the file with appropriate caching headers.
        return Storage::disk('public')->response($path, basename($path), [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
