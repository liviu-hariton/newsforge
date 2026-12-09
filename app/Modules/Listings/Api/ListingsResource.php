<?php

declare(strict_types=1);

namespace App\Modules\Listings\Api;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Platform\Contracts\Editions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Events, classifieds and jobs that are up on the site. The people behind
 * them are reached through the site's form: their e-mail address and phone
 * number never leave through the API.
 */
final readonly class ListingsResource implements ApiResource
{
    public function __construct(private ListingPages $pages, private ListingSettings $settings, private Editions $editions) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'listings',
            fields: [
                Field::make('id', 'integer'),
                Field::make('type', 'enum')->enum(['event', 'classified', 'job']),
                Field::make('locale', 'string'),
                Field::make('title', 'string'),
                Field::make('body', 'text'),
                Field::make('url', 'string'),
                Field::make('category_id', 'integer')->nullable(),
                Field::make('photo_url', 'string')->nullable(),
                Field::make('venue', 'string')->nullable(),
                Field::make('locality', 'string')->nullable(),
                Field::make('region', 'string')->nullable(),
                Field::make('country', 'string')->nullable(),
                Field::make('online', 'boolean'),
                Field::make('online_url', 'string')->nullable(),
                Field::make('starts_at', 'datetime')->nullable(),
                Field::make('ends_at', 'datetime')->nullable(),
                Field::make('all_day', 'boolean'),
                Field::make('recurrence', 'enum')->enum(['weekly', 'monthly'])->nullable(),
                Field::make('organiser', 'string')->nullable(),
                Field::make('organiser_url', 'string')->nullable(),
                Field::make('ticket_url', 'string')->nullable(),
                Field::make('price', 'integer')->nullable(),
                Field::make('price_max', 'integer')->nullable(),
                Field::make('currency', 'string')->nullable(),
                Field::make('price_unit', 'enum')->enum(['hour', 'month', 'year'])->nullable(),
                Field::make('negotiable', 'boolean'),
                Field::make('offer', 'enum')->enum(['sale', 'wanted', 'rent', 'service', 'free'])->nullable(),
                Field::make('employer', 'string')->nullable(),
                Field::make('employer_url', 'string')->nullable(),
                Field::make('employment', 'string')->nullable(),
                Field::make('apply_url', 'string')->nullable(),
                Field::make('deadline', 'datetime')->nullable(),
                Field::make('published_at', 'datetime')->nullable(),
                Field::make('expires_at', 'datetime')->nullable(),
            ],
            filters: [
                Field::make('type', 'enum')->enum(['event', 'classified', 'job']),
                Field::make('locale', 'enum')->enum($this->editions->enabled()),
                Field::make('category', 'integer'),
                Field::make('starts_after', 'datetime'),
            ],
            sorts: ['-published_at', 'published_at', 'starts_at'],
            order: 50,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        $after = $query->filter('starts_after');
        $startsAfter = is_string($after) ? CarbonImmutable::parse($after) : null;
        $builder = $this->live()
            ->when($query->filter('type'), static fn (Builder $q, mixed $type): Builder => $q->where('type', $type))
            ->when($query->filter('locale'), static fn (Builder $q, mixed $locale): Builder => $q->where('locale', $locale))
            ->when($query->filter('category'), static fn (Builder $q, mixed $category): Builder => $q->where('category_id', $category))
            ->when($startsAfter instanceof CarbonImmutable, static fn (Builder $q): Builder => $q->where('starts_at', '>=', $startsAfter));
        $total = (clone $builder)->count();
        [$column, $direction] = $query->order();
        $listings = $builder->with('media')->orderBy($column, $direction)->orderBy('id')->offset($query->offset())->limit($query->perPage)->get();

        return new ApiPage(array_values($listings->map($this->record(...))->all()), $total);
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $listing = $this->live()->with('media')->find((int) $id);

        return $listing instanceof Listing ? $this->record($listing) : null;
    }

    public function create(array $data, ApiCaller $caller): array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    /** @return Builder<Listing> up on the site: published, not yet expired, of a kind the newsroom runs */
    private function live(): Builder
    {
        return Listing::query()->live()->whereIn('type', $this->settings->types)
            ->where(static fn (Builder $q): Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** @return array<string, mixed> */
    private function record(Listing $listing): array
    {
        $moment = static fn (?CarbonImmutable $at): ?string => $at?->utc()->toIso8601ZuluString();
        $photo = $listing->getFirstMedia(Listing::PHOTOS);

        return [
            'id' => $listing->id,
            'type' => $listing->type,
            'locale' => $listing->locale,
            'title' => $listing->title,
            'body' => $listing->body,
            'url' => $this->pages->show($listing),
            'category_id' => $listing->category_id,
            'photo_url' => $photo instanceof Media && $photo->hasGeneratedConversion('large') ? $photo->getUrl('large') : null,
            'venue' => $listing->venue,
            'locality' => $listing->locality,
            'region' => $listing->region,
            'country' => $listing->country,
            'online' => $listing->online,
            'online_url' => $listing->online_url,
            'starts_at' => $moment($listing->starts_at),
            'ends_at' => $moment($listing->ends_at),
            'all_day' => $listing->all_day,
            'recurrence' => $listing->recurrence,
            'organiser' => $listing->organiser,
            'organiser_url' => $listing->organiser_url,
            'ticket_url' => $listing->ticket_url,
            'price' => $listing->price,
            'price_max' => $listing->price_max,
            'currency' => $listing->currency,
            'price_unit' => $listing->price_unit,
            'negotiable' => $listing->negotiable,
            'offer' => $listing->offer,
            'employer' => $listing->employer,
            'employer_url' => $listing->employer_url,
            'employment' => $listing->employment,
            'apply_url' => $listing->apply_url,
            'deadline' => $moment($listing->deadline),
            'published_at' => $moment($listing->published_at),
            'expires_at' => $moment($listing->expires_at),
        ];
    }
}
