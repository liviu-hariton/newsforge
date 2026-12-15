<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property list<string> $previous_slugs
 * @property string|null $summary "what we know so far", kept current by the desk
 * @property string $status active|closed
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Unguarded]
final class Storyline extends Model
{
    public const array STATUSES = ['active', 'closed'];

    /** The path word per language; both are reserved paths. */
    public const array WORDS = ['ro' => 'cronologie', 'en' => 'timeline'];

    public static function word(string $locale): string
    {
        return self::WORDS[$locale] ?? self::WORDS['en'];
    }

    public function url(): string
    {
        return url(self::word($this->locale).'/'.$this->slug);
    }

    /** @return list<int> the stories in it, live or not, in no particular order */
    public function articleIds(): array
    {
        $ids = [];

        foreach ($this->getConnection()->table('storyline_articles')->where('storyline_id', $this->id)->pluck('article_id') as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R{2,}/', (string) $this->summary) ?: []), static fn (string $p): bool => $p !== ''));
    }

    protected function casts(): array
    {
        return [
            'previous_slugs' => 'array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
