<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * One reference rate: `rate` RON for one unit of `currency` on `rate_date`.
 *
 * @property int $id
 * @property string $currency
 * @property string $rate decimal string, never a float
 * @property CarbonImmutable $rate_date
 * @property string $source bnr
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['currency', 'rate', 'rate_date', 'source'])]
final class ExchangeRate extends Model
{
    public const string SOURCE_BNR = 'bnr';

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'rate' => 'string',
            'rate_date' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
