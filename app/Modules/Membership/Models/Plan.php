<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Membership\Data\PlanInterval;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A membership plan: name, benefits, how often it renews and its price in
 * each currency it is sold in.
 *
 * @property int $id
 * @property string $name translatable
 * @property string|null $description translatable
 * @property array<string, list<string>>|null $benefits per locale
 * @property PlanInterval $interval
 * @property int $interval_count
 * @property array<string, int> $prices minor units per currency
 * @property bool $ad_free
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $position
 * @property CarbonImmutable $created_at
 */
#[Fillable(['name', 'description', 'benefits', 'interval', 'interval_count', 'prices', 'ad_free', 'is_active', 'is_featured', 'position'])]
#[Table(name: 'membership_plans')]
final class Plan extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** The name in a language (the plan's first language when it has none in that one). */
    public function nameIn(string $locale): string
    {
        $name = $this->getTranslation('name', $locale);

        return is_string($name) ? $name : '';
    }

    public function price(string $currency): ?Money
    {
        $minor = $this->prices[$currency] ?? null;

        return is_int($minor) ? Money::ofMinor($minor, $currency) : null;
    }

    /** @return list<string> the benefit lines in a language (the first language's when it has none) */
    public function benefitLines(string $locale): array
    {
        $benefits = is_array($this->benefits) ? $this->benefits : [];
        $lines = $benefits[$locale] ?? reset($benefits) ?: [];

        return array_values(array_filter(is_array($lines) ? $lines : [], is_string(...)));
    }

    protected function casts(): array
    {
        return ['interval' => PlanInterval::class, 'benefits' => 'array', 'prices' => 'array', 'ad_free' => 'boolean', 'is_active' => 'boolean', 'is_featured' => 'boolean', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
