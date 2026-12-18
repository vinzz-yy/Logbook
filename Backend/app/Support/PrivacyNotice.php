<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class PrivacyNotice
{
    /**
     * Render the privacy notice using a small, safe subset of formatting:
     * "## Heading" lines and "- " bullet groups. All text is escaped.
     */
    public static function render(?string $notice): HtmlString
    {
        $notice = trim((string) $notice);

        if ($notice === '') {
            return new HtmlString('<p class="text-muted mb-0">No privacy notice has been configured.</p>');
        }

        $html = '';

        foreach (preg_split('/\R{2,}/', $notice) as $block) {
            $block = trim($block);

            if ($block === '') {
                continue;
            }

            if (str_starts_with($block, '## ')) {
                $html .= '<h3>'.e(trim(substr($block, 3))).'</h3>';

                continue;
            }

            $lines = preg_split('/\R/', $block);

            if (str_starts_with(trim($lines[0]), '- ')) {
                $html .= '<ul>';

                foreach ($lines as $line) {
                    $line = trim($line);

                    if (str_starts_with($line, '- ')) {
                        $html .= '<li>'.e(substr($line, 2)).'</li>';
                    }
                }

                $html .= '</ul>';

                continue;
            }

            $html .= '<p>'.nl2br(e($block), false).'</p>';
        }

        return new HtmlString($html);
    }
}
