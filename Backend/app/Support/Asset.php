<?php

namespace App\Support;

class Asset
{
    /**
     * Build a public asset URL with a file-modification version so browsers
     * pick up CSS/JS changes without needing a hard refresh.
     */
    public static function url(string $path): string
    {
        $path = ltrim($path, '/');
        $url = url('/assets/'.$path);
        $publicPath = public_path('assets/'.$path);

        if (is_file($publicPath)) {
            $url .= '?v='.filemtime($publicPath);
        }

        return $url;
    }
}
