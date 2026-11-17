<?php

declare(strict_types=1);

namespace App\Modules\Comments\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Comment rules (after Coral): who may comment, pre-moderation, banned and
 * suspect words, the repeat-offender threshold, the edit window.
 */
final class CommentSettings extends Settings
{
    public bool $enabled = true;

    /** readers (any account) or members */
    public string $who = 'readers';

    /** all (every comment waits), new_readers (their first comments wait), none */
    public string $premoderation = 'new_readers';

    /** How many of a reader's first comments wait for a moderator, under new_readers. */
    public int $new_reader_comments = 3;

    /** One per line: a comment with one is refused (the author is told why). */
    public string $banned_words = '';

    /** One per line: a comment with one waits for a moderator. */
    public string $suspect_words = '';

    /** A reader whose comments were removed at this rate (%) or more waits for moderation… */
    public int $offender_rate = 30;

    /** …once they have at least this many comments judged. */
    public int $offender_minimum = 5;

    /** Minutes a reader may still edit their comment. */
    public int $edit_minutes = 15;

    public int $max_length = 1500;

    /** A note above the comments, e.g. "Moderated before publishing between 22:00 and 07:00". */
    public ?string $notice = null;

    public static function group(): string
    {
        return 'comments';
    }

    /** @return list<string> */
    public static function words(string $list): array
    {
        return array_values(array_filter(array_map(static fn (string $w): string => mb_strtolower(trim($w)), preg_split('/\R/', $list) ?: []), static fn (string $w): bool => $w !== ''));
    }
}
