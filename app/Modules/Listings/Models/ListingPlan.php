<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use App\Modules\Listings\Data\PlanTerms;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A way to post one type of listing: what it costs (free, a price, another
 * one for members), how long the listing stays up, how many photos it takes,
 * whether it is promoted, and who can choose it.
 *
 * @property int $id
 * @property string $type event, classified, job
 * @property string $name translated
 * @property string|null $description translated
 * @property int $price minor units, the newsroom's currency; 0 = free
 * @property int|null $member_price null = the same price
 * @property int|null $days null for events
 * @property int $photos
 * @property int $featured_days
 * @property string $audience everyone, accounts, members
 * @property int|null $max_active
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $position
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['type', 'name', 'description', 'price', 'member_price', 'days', 'photos', 'featured_days', 'audience', 'max_active', 'is_active', 'is_featured', 'position'])]
final class ListingPlan extends Model
{
    use HasTranslations;

    public const array AUDIENCES = ['everyone', 'accounts', 'members'];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    public function nameIn(string $locale): string
    {
        $name = $this->getTranslation('name', $locale, true);

        return is_string($name) ? $name : '';
    }

    public function descriptionIn(string $locale): ?string
    {
        $description = $this->getTranslation('description', $locale, true);

        return is_string($description) && $description !== '' ? $description : null;
    }

    public function money(int $minor): Money
    {
        return Money::ofMinor($minor, config()->string('newsforge.currency'));
    }

    public function priceFor(bool $member): Money
    {
        return $this->money($member && $this->member_price !== null ? $this->member_price : $this->price);
    }

    public function terms(): PlanTerms
    {
        return new PlanTerms($this->id, $this->days, max(1, $this->photos), $this->featured_days);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'member_price' => 'integer',
            'days' => 'integer',
            'photos' => 'integer',
            'featured_days' => 'integer',
            'max_active' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'position' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
