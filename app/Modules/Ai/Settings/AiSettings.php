<?php

declare(strict_types=1);

namespace App\Modules\Ai\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Settings → AI: which provider and model each feature uses, with a fallback, its budgets, the price table the
 * budgets are counted with, and how the newsroom writes. Provider keys are not here: they are integrations
 * (Settings → Integrations, encrypted).
 */
final class AiSettings extends Settings
{
    /**
     * Feature => enabled, provider, model, fallback, fallback_model, daily_budget and monthly_budget (millionths of
     * the currency, or null for none).
     *
     * Only @phpstan-var: spatie/laravel-settings reads a plain var tag and cannot type a mixed map.
     *
     * @phpstan-var array<string, array<string, mixed>>
     */
    public array $features = [];

    /**
     * Model => input and output price for a million tokens, in millionths of the currency.
     *
     * Only @phpstan-var: spatie/laravel-settings reads a plain var tag and cannot type a mixed map.
     *
     * @phpstan-var array<string, array<string, int>>
     */
    public array $prices = [];

    /** The currency of the price table and the budgets (providers bill in US dollars). */
    public string $currency = 'USD';

    /** How the newsroom writes, given to every feature that drafts text. */
    public string $style = '';

    /** Terms and their translations, for AI translations of stories (see Content\\Support\\Glossary). */
    public string $glossary = '';

    public static function group(): string
    {
        return 'ai';
    }
}
