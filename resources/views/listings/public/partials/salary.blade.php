@php($fmt = static fn (int $minor): string => \App\Support\MoneyFormat::format($listing->money($minor), $locale))
{{ $listing->price_max !== null && $listing->price_max !== $listing->price ? $fmt($listing->price).' – '.$fmt($listing->price_max) : $fmt($listing->price) }}@if ($listing->price_unit) / {{ __('listings.salary_units.'.$listing->price_unit) }}@endif
