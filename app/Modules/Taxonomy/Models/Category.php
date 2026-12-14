<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Models;

use App\Modules\Taxonomy\Database\Factories\CategoryFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A node in the category tree. `path` (ltree of ids from the root) is set on
 * create and rewritten for the whole subtree by MoveCategory. The public
 * address nests the slugs of its ancestors ("sport/fotbal").
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $path e.g. "3.17.42"
 * @property string $name translated
 * @property string $slug translated: this level's segment
 * @property string|null $description translated
 * @property string|null $seo_title translated
 * @property string|null $seo_description translated
 * @property int $position
 * @property bool $is_active
 * @property string|null $media_topic IPTC Media Topic code
 * @property-read Category|null $parent
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['parent_id', 'name', 'slug', 'description', 'seo_title', 'seo_description', 'position', 'is_active'])]
#[UseFactory(CategoryFactory::class)]
final class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use HasTranslations;

    public const string TYPE = 'category';

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'description', 'seo_title', 'seo_description'];

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    /**
     * Everything below it, at any depth.
     *
     * @return Builder<Category>
     */
    public function descendants(): Builder
    {
        return self::query()->whereRaw('path <@ ?::ltree', [$this->path])->whereKeyNot($this->id);
    }

    /**
     * The chain from the root down to its parent.
     *
     * @return Builder<Category>
     */
    public function ancestors(): Builder
    {
        return self::query()->whereRaw('path @> ?::ltree', [$this->path])->whereKeyNot($this->id)->orderByRaw('nlevel(path)');
    }

    #[Override]
    protected static function booted(): void
    {
        self::creating(static function (self $category): void {
            $id = $category->getConnection()->scalar("SELECT nextval('categories_id_seq')");
            $category->id = is_numeric($id) ? (int) $id : throw new LogicException('No id for the new category.');
            $parentPath = $category->parent_id === null ? null : self::query()->whereKey($category->parent_id)->value('path');
            $category->path = is_string($parentPath) ? $parentPath.'.'.$category->id : (string) $category->id;
        });

        self::updating(static function (self $category): void {
            if ($category->isDirty('parent_id') && ! $category->isDirty('path')) {
                throw new LogicException('Move a category with MoveCategory, which updates its subtree.');
            }
        });
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
