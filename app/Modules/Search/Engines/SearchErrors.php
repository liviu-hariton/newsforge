<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use Psr\Http\Client\NetworkExceptionInterface;
use Throwable;
use Typesense\Exceptions\HTTPStatus0Error;
use Typesense\Exceptions\ObjectNotFound;
use Typesense\Exceptions\RequestUnauthorized;
use Typesense\Exceptions\ServiceUnavailable;
use Typesense\Exceptions\Timeout;

/**
 * What a failed Typesense call means, in the newsroom's words. The server's
 * own answer is never shown: a node address can point anywhere on the
 * server's network, and its replies stay on the server.
 */
final class SearchErrors
{
    public static function describe(Throwable $error, string $step = 'key'): string
    {
        $key = match (true) {
            $error instanceof RequestUnauthorized => $step === 'key' ? 'key_refused' : 'key_not_allowed',
            $error instanceof NetworkExceptionInterface, $error instanceof Timeout, $error instanceof HTTPStatus0Error => 'unreachable',
            $error instanceof ServiceUnavailable => 'unavailable',
            $error instanceof ObjectNotFound => 'not_typesense',
            default => 'failed',
        };
        $message = __('search.settings.errors.'.$key);

        return is_string($message) ? $message : $key;
    }
}
