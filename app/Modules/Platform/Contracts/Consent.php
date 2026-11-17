<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\ConsentPurpose;

/**
 * The reader's choice about what is not strictly necessary (GDPR, ePrivacy):
 * modules register the purposes they need (ads, external content,
 * measurement); nothing in a purpose loads until the reader agrees to it.
 */
interface Consent
{
    public function register(ConsentPurpose $purpose): void;

    /**
     * The registered purposes that something on the site uses now.
     *
     * @return list<ConsentPurpose>
     */
    public function purposes(): array;

    /** Whether the reader has made a choice (accept, refuse or pick). */
    public function decided(): bool;

    public function granted(string $purpose): bool;

    /** @return list<string> the purposes the reader agreed to */
    public function grantedPurposes(): array;
}
