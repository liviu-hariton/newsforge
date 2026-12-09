<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use Illuminate\Support\HtmlString;

/** A listing's plain text as HTML: paragraphs and line breaks, nothing else. */
final class Text
{
    public static function html(string $text): HtmlString
    {
        $html = '';

        foreach (preg_split('/\n{2,}/', trim($text)) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $html .= '<p>'.nl2br(e(trim($paragraph)), false).'</p>';
            }
        }

        return new HtmlString($html);
    }
}
