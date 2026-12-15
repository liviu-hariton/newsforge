<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\WebResponse;

/**
 * Fetches public web addresses for features that reach another site (the
 * WordPress importer, webhooks). Only http(s) to hosts whose every address is public:
 * loopback, private, link-local and reserved addresses are never reached,
 * redirects are checked again hop by hop, and a body over the limit is cut
 * off. The address that was checked is the one connected to.
 */
interface PublicWeb
{
    /**
     * @param  array<string, string>  $headers
     * @return WebResponse|null null when the address may not be fetched, cannot be reached or answers too much
     */
    public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): ?WebResponse;

    /**
     * Saves the body to a temporary file the caller deletes.
     *
     * @return WebResponse|null with $path set and $body empty
     */
    public function download(string $url, int $maxBytes): ?WebResponse;

    /**
     * Posts a body and returns the answer, whatever its status. Redirects are not followed (a 3xx is the answer).
     *
     * @param  array<string, string>  $headers
     * @return WebResponse|null null when the address may not be reached, does not answer in time or answers too much
     */
    public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): ?WebResponse;

    /**
     * Sends a DELETE and returns the answer, whatever its status. Redirects are not followed.
     *
     * @param  array<string, string>  $headers
     */
    public function delete(string $url, array $headers = [], int $timeout = 10): ?WebResponse;

    /** Whether an address may be reached at all (http or https, every address of its host public), without reaching it. */
    public function allows(string $url): bool;
}
