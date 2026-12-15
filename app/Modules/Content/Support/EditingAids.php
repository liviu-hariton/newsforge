<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Content\Ai\CopyEdit;
use App\Modules\Content\Ai\EditingAid;
use App\Modules\Content\Ai\Headlines;
use App\Modules\Content\Ai\KeyPoints;
use App\Modules\Content\Ai\TagSuggestions;

/** The story editor's AI aids, in the order the AI tab shows them. */
final readonly class EditingAids
{
    /** @var array<string, class-string<EditingAid>> */
    public const array AIDS = [
        Headlines::KEY => Headlines::class,
        KeyPoints::KEY => KeyPoints::class,
        TagSuggestions::KEY => TagSuggestions::class,
        CopyEdit::KEY => CopyEdit::class,
    ];

    public function __construct(private Assistant $assistant) {}

    public function find(string $key): ?EditingAid
    {
        $class = self::AIDS[$key] ?? null;

        return $class === null ? null : resolve($class);
    }

    /** @return list<string> the aids switched on, with a provider */
    public function available(): array
    {
        return array_values(array_filter(array_keys(self::AIDS), $this->assistant->available(...)));
    }

    /** @return list<string> every story field an aid may fill (recorded under Art. 50 when saved with its token) */
    public static function fields(): array
    {
        $fields = [];

        foreach (self::AIDS as $class) {
            $fields = [...$fields, ...resolve($class)->fields()];
        }

        return $fields;
    }
}
