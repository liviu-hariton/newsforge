<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A desk mirrors part of the real newsroom (politics, local, sport): its
 * members, its desk editors, its workflow and the sign-offs a story needs.
 *
 * @property int $id
 * @property int $workflow_id
 * @property bool $enforce_signoff only stories in a ready stage may be published
 * @property bool $is_active
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Workflow $workflow
 * @property-read Collection<int, Check> $checks
 * @property-read Collection<int, User> $members
 */
#[Fillable(['name', 'description', 'workflow_id', 'enforce_signoff', 'is_active', 'position'])]
final class Desk extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** @return BelongsTo<Workflow, $this> */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_editor');
    }

    /** @return HasMany<Check, $this> */
    public function checks(): HasMany
    {
        return $this->hasMany(Check::class)->orderBy('position')->orderBy('id');
    }

    public function label(): string
    {
        $name = $this->getTranslation('name', app()->getLocale(), true);

        return is_string($name) ? $name : '';
    }

    protected function casts(): array
    {
        return ['enforce_signoff' => 'boolean', 'is_active' => 'boolean', 'position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
