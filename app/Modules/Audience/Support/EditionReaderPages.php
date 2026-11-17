<?php

declare(strict_types=1);

namespace App\Modules\Audience\Support;

use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Platform\Contracts\Editions;

final readonly class EditionReaderPages implements ReaderPages
{
    /** The path words per language; the English ones serve every other language. Both answer in every edition. */
    public const array WORDS = [
        'ro' => ['account' => 'cont', 'login' => 'intrare', 'register' => 'inregistrare', 'forgot' => 'parola-uitata', 'reset' => 'parola-noua', 'link' => 'link', 'verify' => 'confirmare', 'saved' => 'de-citit', 'following' => 'urmaresc', 'history' => 'istoric', 'preferences' => 'preferinte', 'data' => 'datele-mele', 'logout' => 'iesire', 'social' => 'conectare'],
        'en' => ['account' => 'account', 'login' => 'sign-in', 'register' => 'register', 'forgot' => 'forgot-password', 'reset' => 'new-password', 'link' => 'link', 'verify' => 'confirm', 'saved' => 'reading-list', 'following' => 'following', 'history' => 'history', 'preferences' => 'preferences', 'data' => 'my-data', 'logout' => 'sign-out', 'social' => 'connect'],
    ];

    public function __construct(private Editions $editions) {}

    /** The route pattern for a page: its word in every language. */
    public static function pattern(string $page): string
    {
        return implode('|', array_unique(array_map(static fn (array $words): string => $words[$page], self::WORDS)));
    }

    public function url(string $page, string $locale, string $tail = ''): string
    {
        $words = self::WORDS[$locale] ?? self::WORDS['en'];
        $path = $this->editions->prefix($locale).'/'.$words['account'].($page === 'account' ? '' : '/'.$words[$page]);

        return url($path.($tail !== '' ? '/'.ltrim($tail, '/') : ''));
    }
}
