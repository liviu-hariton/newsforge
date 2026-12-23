<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\Request;

/**
 * Where listings live in an edition: "/evenimente", "/en/jobs", a listing
 * at "/anunturi/12-casa-cu-ponton", the reader's own at "/cont/anunturi".
 * The words of both languages answer in every edition.
 */
final readonly class ListingPages
{
    public const array WORDS = [
        'ro' => ['event' => 'evenimente', 'classified' => 'anunturi', 'job' => 'joburi', 'account' => 'cont/anunturi', 'new' => 'adauga'],
        'en' => ['event' => 'events', 'classified' => 'classifieds', 'job' => 'jobs', 'account' => 'account/listings', 'new' => 'new'],
    ];

    public function __construct(private Editions $editions) {}

    public function url(string $page, string $locale, string $tail = ''): string
    {
        return url($this->editions->prefix($locale).'/'.self::words($locale)[$page].($tail === '' ? '' : '/'.ltrim($tail, '/')));
    }

    /** Posting without an account: "/evenimente/adauga". */
    public function guestForm(string $type, string $locale): string
    {
        return $this->url($type, $locale, self::words($locale)['new']);
    }

    public function show(Listing $listing, string $suffix = ''): string
    {
        return $this->url($listing->type, $listing->locale, $listing->key().$suffix);
    }

    /** The edition a request is for ("/en/…" or the default); an edition that is off is a 404. */
    public function locale(Request $request): string
    {
        $edition = $request->route('edition');
        $locale = $this->editions->default();

        if (is_string($edition)) {
            abort_unless($this->editions->isEnabled($edition) && $edition !== $locale, 404);
            $locale = $edition;
        }

        app()->setLocale($locale);

        return $locale;
    }

    /** @return array<string, string> */
    public static function words(string $locale): array
    {
        return self::WORDS[$locale] ?? self::WORDS['en'];
    }
}
