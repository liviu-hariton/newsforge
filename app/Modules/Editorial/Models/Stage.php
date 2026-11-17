<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use App\Modules\Editorial\Data\StageKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property int $workflow_id
 * @property StageKind $kind
 * @property list<int>|null $entry_role_ids roles allowed to move a story into this stage; empty: whoever may edit it
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('workflow_stages')]
#[Fillable(['workflow_id', 'name', 'kind', 'entry_role_ids', 'position'])]
final class Stage extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @return BelongsTo<Workflow, $this> */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function label(): string
    {
        $name = $this->getTranslation('name', app()->getLocale(), true);

        return is_string($name) ? $name : '';
    }

    protected function casts(): array
    {
        return ['kind' => StageKind::class, 'entry_role_ids' => 'array', 'position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
