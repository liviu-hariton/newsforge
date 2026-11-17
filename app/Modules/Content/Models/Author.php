<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Models\User;
use App\Modules\Content\Database\Factories\AuthorFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A byline. Often a staff account, but guest writers and agencies need no
 * account. Its public page lives at /autor/{slug} (/en/author/{slug}).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $job_title translated
 * @property string|null $bio translated
 * @property string|null $expertise translated, comma-separated
 * @property string|null $email public contact
 * @property int|null $photo_media_id
 * @property list<string>|null $profiles profile URLs (sameAs)
 * @property bool $is_active
 * @property-read User|null $user
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'name', 'slug', 'job_title', 'bio', 'expertise', 'email', 'photo_media_id', 'profiles', 'is_active'])]
#[UseFactory(AuthorFactory::class)]
final class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    use HasTranslations;

    public const string TYPE = 'author';

    /** @var list<string> */
    public array $translatable = ['job_title', 'bio', 'expertise'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Article, $this> */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class)->withPivot('position');
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'profiles' => 'array',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
