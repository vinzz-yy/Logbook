<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FrontendAssetController extends Controller
{
    private const ALLOWED = [
        'css' => ['css'],
        'js' => ['js'],
        'ui' => ['png', 'jpg', 'jpeg', 'svg', 'webp', 'gif', 'ico', 'woff', 'woff2', 'ttf'],
    ];

    /**
     * Map the public asset route area to its authored source folder.
     */
    private const DIRECTORIES = [
        'css' => 'css',
        'js' => 'function',
        'ui' => 'ui',
    ];

    /**
     * Stream authored frontend assets without copying them into public/.
     */
    public function css(string $file): BinaryFileResponse
    {
        return $this->serve('css', $file);
    }

    public function js(string $file): BinaryFileResponse
    {
        return $this->serve('js', $file);
    }

    public function ui(string $path): BinaryFileResponse
    {
        return $this->serve('ui', $path);
    }

    private function serve(string $area, string $path): BinaryFileResponse
    {
        $base = realpath(base_path('../Frontend/'.self::DIRECTORIES[$area]));

        abort_unless($base !== false, 404);

        $candidate = realpath($base.DIRECTORY_SEPARATOR.str_replace(['..', '\\'], ['', '/'], $path));

        abort_unless(
            $candidate !== false
            && str_starts_with($candidate, $base.DIRECTORY_SEPARATOR)
            && is_file($candidate),
            404
        );

        $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));

        abort_unless(in_array($extension, self::ALLOWED[$area], true), 404);

        $mime = match ($extension) {
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            default => 'application/octet-stream',
        };

        return response()->file($candidate, [
            'Content-Type' => $mime,
            // Cache authored assets briefly so navigation does not re-download
            // every CSS/JS file through Laravel. A normal refresh still picks
            // up changes after five minutes (or immediately with a hard refresh).
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
