<?php

declare(strict_types=1);

namespace App\Modules\Membership\Support;

use App\Modules\Platform\Contracts\Editions;

/** The membership pages in an edition: "/abonare", "/en/subscribe", the thank-you page and the reader's own. */
final readonly class MembershipPages
{
    /** The path words per language; both answer in every edition. */
    public const array WORDS = [
        'ro' => ['plans' => 'abonare', 'thanks' => 'abonare/multumim', 'account' => 'cont/abonament', 'donate' => 'donatii', 'donated' => 'donatii/multumim', 'supporters' => 'sustinatori'],
        'en' => ['plans' => 'subscribe', 'thanks' => 'subscribe/thank-you', 'account' => 'account/membership', 'donate' => 'donate', 'donated' => 'donate/thank-you', 'supporters' => 'supporters'],
    ];

    public function __construct(private Editions $editions) {}

    /** @param 'plans'|'thanks'|'account'|'donate'|'donated'|'supporters' $page */
    public function url(string $page, string $locale): string
    {
        return url($this->editions->prefix($locale).'/'.(self::WORDS[$locale] ?? self::WORDS['en'])[$page]);
    }

    public static function language(string $locale): string
    {
        return isset(self::WORDS[$locale]) ? $locale : 'en';
    }
}
