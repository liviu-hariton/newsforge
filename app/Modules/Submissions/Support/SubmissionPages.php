<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Support;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Submissions\Contracts\SubmissionPage;
use App\Modules\Submissions\Settings\SubmissionSettings;

/** The public addresses: the form and the reader's own list, per language. */
final readonly class SubmissionPages implements SubmissionPage
{
    public const array WORDS = [
        'ro' => ['form' => 'trimite-foto', 'account' => 'cont/fotografii'],
        'en' => ['form' => 'send-photos', 'account' => 'account/photos'],
    ];

    public function __construct(private Editions $editions, private ReaderAccounts $readers, private SubmissionSettings $settings) {}

    public function url(string $locale, string $page = 'form'): ?string
    {
        return $this->settings->enabled && $this->readers->enabled() ? $this->page($page, $locale) : null;
    }

    public function page(string $page, string $locale): string
    {
        $words = self::WORDS[$locale] ?? self::WORDS['en'];

        return url($this->editions->prefix($locale).'/'.$words[$page]);
    }
}
