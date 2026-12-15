<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use App\Modules\Wire\Contracts\WireReader;

/** The feed formats a source can have, and their readers. */
final class Formats
{
    /** @var array<string, class-string<WireReader>> */
    public const array READERS = [
        'rss' => FeedReader::class,
        'ninjs' => NinjsReader::class,
        'newsml' => NewsmlReader::class,
        'demo' => DemoReader::class,
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::READERS);
    }

    public static function reader(string $format): WireReader
    {
        $class = self::READERS[$format] ?? throw new UnreadableFeed('format');

        return resolve($class);
    }
}
