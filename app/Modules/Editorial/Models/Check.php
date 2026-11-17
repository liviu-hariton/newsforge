<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A sign-off a desk's stories need before they are ready (desk editor,
 * legal check, photo rights).
 *
 * @property int $id
 * @property int $desk_id
 * @property list<int>|null $role_ids who may sign it; empty: the desk's editors
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('desk_checks')]
#[Fillable(['desk_id', 'label', 'role_ids', 'position'])]
final class Check extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['label'];

    public function text(): string
    {
        $label = $this->getTranslation('label', app()->getLocale(), true);

        return is_string($label) ? $label : '';
    }

    protected function casts(): array
    {
        return ['role_ids' => 'array', 'position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
