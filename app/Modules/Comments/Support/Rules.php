<?php

declare(strict_types=1);

namespace App\Modules\Comments\Support;

use App\Modules\Comments\Settings\CommentSettings;
use Illuminate\Support\Facades\DB;

/**
 * Where a new comment goes: refused (with the reason the author is shown),
 * waiting for a moderator (and why), or published at once.
 */
final readonly class Rules
{
    public const string PUBLISH = 'publish';

    public const string HOLD = 'hold';

    public const string REFUSE = 'refuse';

    public function __construct(private CommentSettings $settings) {}

    /** @return array{0: string, 1: ?string} the outcome, and why (held_for, or the refusal's reason key) */
    public function judge(int $readerId, string $body): array
    {
        $reader = DB::table('comment_readers')->where('reader_id', $readerId)->first();

        if (is_object($reader) && ($reader->blocked ?? false)) {
            return [self::REFUSE, 'blocked'];
        }

        if (self::contains($body, CommentSettings::words($this->settings->banned_words))) {
            return [self::REFUSE, 'banned_words'];
        }

        if ($this->settings->premoderation === 'all') {
            return [self::HOLD, 'premoderation'];
        }

        if (is_object($reader) && ($reader->premoderate ?? false)) {
            return [self::HOLD, 'reader'];
        }

        $judged = DB::table('comments')->where('reader_id', $readerId)->whereIn('status', ['published', 'removed'])->count();
        $removed = DB::table('comments')->where('reader_id', $readerId)->where('status', 'removed')->count();

        if ($judged >= max(1, $this->settings->offender_minimum) && $removed * 100 >= $this->settings->offender_rate * $judged && $this->settings->offender_rate > 0) {
            return [self::HOLD, 'offender'];
        }

        if ($this->settings->premoderation === 'new_readers' && DB::table('comments')->where('reader_id', $readerId)->where('status', 'published')->count() < $this->settings->new_reader_comments) {
            return [self::HOLD, 'new_reader'];
        }

        if (self::contains($body, CommentSettings::words($this->settings->suspect_words))) {
            return [self::HOLD, 'suspect_words'];
        }

        return [self::PUBLISH, null];
    }

    /**
     * Whole words or phrases, any case; a word ending in * matches every word
     * that starts with it ("primar*": primarul, primarului), for inflected languages.
     *
     * @param  list<string>  $words
     */
    public static function contains(string $text, array $words): bool
    {
        $text = mb_strtolower($text);

        foreach ($words as $word) {
            $stem = str_ends_with($word, '*');
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote(rtrim($word, '*'), '/').($stem ? '' : '(?![\p{L}\p{N}])').'/u';

            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
