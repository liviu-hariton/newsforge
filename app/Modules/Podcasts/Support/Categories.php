<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Support;

/**
 * Apple Podcasts categories (podcasters.apple.com, the list Spotify and
 * others read too): the top level, and News with its subcategories, which is
 * where a newsroom's shows belong. Stored as "News" or "News > Politics".
 */
final class Categories
{
    public const array ALL = [
        'News', 'News > Daily News', 'News > Politics', 'News > Business News', 'News > Tech News', 'News > Sports News', 'News > News Commentary', 'News > Entertainment News',
        'Arts', 'Business', 'Comedy', 'Education', 'Fiction', 'Government', 'Health & Fitness', 'History', 'Kids & Family', 'Leisure', 'Music',
        'Religion & Spirituality', 'Science', 'Society & Culture', 'Sports', 'Technology', 'True Crime', 'TV & Film',
    ];

    /** @return array{0: string, 1: string|null} the category and its subcategory */
    public static function split(string $category): array
    {
        $parts = array_map(trim(...), explode('>', $category, 2));

        return [$parts[0], $parts[1] ?? null];
    }
}
