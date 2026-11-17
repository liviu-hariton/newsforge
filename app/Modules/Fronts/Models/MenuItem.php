<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $menu_id
 * @property int $position
 * @property string $label
 * @property string|null $target_type category|tag|topic|page|article
 * @property int|null $target_id
 * @property string|null $url
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['menu_id', 'position', 'label', 'target_type', 'target_id', 'url'])]
final class MenuItem extends Model {}
