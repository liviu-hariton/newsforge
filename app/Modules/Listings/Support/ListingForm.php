<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingCategory;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The fields of a listing, shared by the reader's form and the admin's: the
 * rules for each type, then the values as the record keeps them (money in
 * minor units, times on the newsroom's clock).
 */
final class ListingForm
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $type, bool $staff = false): array
    {
        $url = ['nullable', 'string', 'max:500', 'url:http,https'];
        $money = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100000000'];
        $rules = [
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'body' => ['required', 'string', 'min:20', 'max:6000'],
            'category_id' => ['nullable', 'integer', Rule::exists('listing_categories', 'id')->where('type', $type)],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +().\/-]{6,40}$/'],
            'venue' => ['nullable', 'string', 'max:200'],
            'street' => ['nullable', 'string', 'max:200'],
            'locality' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'online' => ['boolean'],
            'online_url' => $url,
        ];

        $rules += match ($type) {
            'event' => [
                'starts_at' => ['required', 'date'],
                'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
                'all_day' => ['boolean'],
                'recurrence' => ['nullable', Rule::in(Listing::RECURRENCES)],
                'recurrence_until' => ['nullable', 'required_with:recurrence', 'date', 'after:starts_at', 'before:'.CarbonImmutable::now()->addYears(2)->toDateString()],
                'organiser' => ['nullable', 'string', 'max:200'],
                'organiser_url' => $url,
                'ticket_url' => $url,
                'free' => ['boolean'],
                'price' => $money,
            ],
            'classified' => [
                'offer' => ['required', Rule::in(Listing::OFFERS)],
                'seller' => ['required', Rule::in(Listing::SELLERS)],
                'price' => $money,
                'negotiable' => ['boolean'],
                'locality' => ['required', 'string', 'max:120'],
            ],
            default => [
                'employer' => ['required', 'string', 'max:200'],
                'employer_url' => $url,
                'employment' => ['required', Rule::in(Listing::EMPLOYMENT)],
                'price' => $money,
                'price_max' => [...$money, 'gte:price'],
                'price_unit' => ['nullable', 'required_with:price', Rule::in(Listing::SALARY_UNITS)],
                'apply_url' => $url,
                'deadline' => ['nullable', 'date', 'after_or_equal:today'],
                'locality' => ['required_unless:online,1', 'nullable', 'string', 'max:120'],
            ],
        };

        if ($staff) {
            $rules['locale'] = ['required', Rule::in(config()->array('newsforge.editions.locales'))];
        }

        return $rules;
    }

    /** @return array<string, string> the field names in messages */
    public static function attributes(): array
    {
        $names = [];

        foreach (['title', 'body', 'category_id', 'contact_name', 'contact_email', 'contact_phone', 'venue', 'street', 'locality', 'region', 'starts_at', 'ends_at', 'recurrence_until', 'offer', 'seller', 'price', 'price_max', 'price_unit', 'employer', 'employment', 'deadline', 'online_url', 'ticket_url', 'organiser_url', 'employer_url', 'apply_url', 'latitude', 'longitude'] as $field) {
            $names[$field] = mb_strtolower((string) __('listings.fields.'.$field));
        }

        return $names;
    }

    /**
     * The validated values, as the record keeps them.
     *
     * @return array<model-property<Listing>, mixed>
     */
    public static function values(Request $request, string $type): array
    {
        $text = static fn (string $field): ?string => $request->filled($field) ? $request->string($field)->trim()->value() : null;
        $currency = config()->string('newsforge.currency');
        $minor = static fn (string $field): ?int => $request->filled($field) && is_numeric($request->input($field))
            ? Money::of((string) $request->input($field), $currency, roundingMode: RoundingMode::HalfUp)->getMinorAmount()->toInt()
            : null;
        $tz = config()->string('app.timezone');
        $time = static fn (string $field): ?CarbonImmutable => $request->filled($field) ? CarbonImmutable::parse($request->string($field)->value(), $tz) : null;
        $title = $request->string('title')->trim()->squish()->value();

        $values = [
            'title' => $title,
            'slug' => Str::limit(Str::slug($title), 120, '') ?: $type,
            'body' => self::body($request->string('body')->value()),
            'category_id' => $request->filled('category_id') ? $request->integer('category_id') : null,
            'contact_name' => $request->string('contact_name')->trim()->value(),
            'contact_email' => $request->string('contact_email')->trim()->lower()->value(),
            'contact_phone' => $text('contact_phone'),
            'venue' => $text('venue'),
            'street' => $text('street'),
            'locality' => $text('locality'),
            'region' => $text('region'),
            'country' => $request->filled('country') ? $request->string('country')->upper()->value() : null,
            'latitude' => $text('latitude'),
            'longitude' => $text('longitude'),
            'online' => $request->boolean('online'),
            'online_url' => $text('online_url'),
            'currency' => $currency,
        ];

        return [...$values, ...match ($type) {
            'event' => [
                'starts_at' => $time('starts_at'),
                'ends_at' => $time('ends_at'),
                'all_day' => $request->boolean('all_day'),
                'recurrence' => $text('recurrence'),
                'recurrence_until' => $request->filled('recurrence') ? $time('recurrence_until') : null,
                'organiser' => $text('organiser'),
                'organiser_url' => $text('organiser_url'),
                'ticket_url' => $text('ticket_url'),
                'price' => $request->boolean('free') ? 0 : $minor('price'),
            ],
            'classified' => [
                'offer' => $text('offer'),
                'seller' => $text('seller'),
                'price' => $text('offer') === 'free' ? 0 : $minor('price'),
                'negotiable' => $request->boolean('negotiable'),
            ],
            default => [
                'employer' => $text('employer'),
                'employer_url' => $text('employer_url'),
                'employment' => $text('employment'),
                'price' => $minor('price'),
                'price_max' => $minor('price_max'),
                'price_unit' => $request->filled('price') ? $text('price_unit') : null,
                'apply_url' => $text('apply_url'),
                'deadline' => $request->filled('deadline') ? $time('deadline')?->startOfDay() : null,
            ],
        }];
    }

    /** @return array<int, string> the type's categories, in the given edition */
    public static function categories(string $type, string $locale): array
    {
        $names = [];

        foreach (ListingCategory::query()->where('type', $type)->orderBy('position')->orderBy('id')->get() as $category) {
            $names[$category->id] = $category->nameIn($locale);
        }

        return $names;
    }

    /** Plain text: tidy line ends, at most one blank line between paragraphs. */
    private static function body(string $body): string
    {
        $body = (string) preg_replace("/\r\n?/", "\n", trim($body));

        return (string) preg_replace("/\n{3,}/", "\n\n", $body);
    }
}
