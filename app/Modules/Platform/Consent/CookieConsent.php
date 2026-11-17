<?php

declare(strict_types=1);

namespace App\Modules\Platform\Consent;

use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Data\ConsentPurpose;

/**
 * The choice lives in one cookie, `nf_consent`, set only when the reader
 * chooses ("v1:ads,external" or "v1:" for refuse all); read on every call,
 * never cached, so one request's reader never colours another's.
 */
final class CookieConsent implements Consent
{
    public const string COOKIE = 'nf_consent';

    /** Six months, then the reader is asked again. */
    public const int MINUTES = 60 * 24 * 182;

    /** @var array<string, ConsentPurpose> */
    private array $purposes = [];

    public function register(ConsentPurpose $purpose): void
    {
        $this->purposes[$purpose->key] = $purpose;
    }

    public function purposes(): array
    {
        $active = array_values(array_filter($this->purposes, static fn (ConsentPurpose $p): bool => ($p->inUse)()));
        usort($active, static fn (ConsentPurpose $a, ConsentPurpose $b): int => $a->order <=> $b->order);

        return $active;
    }

    public function decided(): bool
    {
        return $this->stored() !== null;
    }

    public function granted(string $purpose): bool
    {
        return in_array($purpose, $this->stored() ?? [], true);
    }

    public function grantedPurposes(): array
    {
        return array_values(array_intersect($this->stored() ?? [], array_keys($this->purposes)));
    }

    /** @param list<string> $purposes */
    public static function value(array $purposes): string
    {
        return 'v1:'.implode(',', $purposes);
    }

    /** @return list<string>|null null: no choice yet */
    private function stored(): ?array
    {
        $request = request();
        $value = $request->cookies->get(self::COOKIE);

        if (! is_string($value) || ! str_starts_with($value, 'v1:')) {
            return null;
        }

        return array_values(array_filter(explode(',', substr($value, 3)), static fn (string $key): bool => preg_match('/^[a-z_]{1,30}$/', $key) === 1));
    }
}
