<?php

declare(strict_types=1);

namespace App\Modules\Trust\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $year
 * @property string $source
 * @property string|null $payer
 * @property int $amount minor units
 * @property string $currency
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('ownership_funding')]
#[Fillable(['year', 'source', 'payer', 'amount', 'currency', 'position'])]
final class Funding extends Model
{
    public const array SOURCES = ['state_advertising', 'third_country_advertising'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'amount' => 'integer', 'position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
