<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use Aws\Exception\AwsException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Support\Str;
use Throwable;

/**
 * Says in plain words why the bucket refused, from the S3 error code buried in
 * Flysystem's exception chain. The keys are never part of these messages.
 */
final class StorageErrors
{
    private const array KNOWN = ['InvalidAccessKeyId', 'SignatureDoesNotMatch', 'NoSuchBucket', 'AccessDenied', 'PermanentRedirect', 'AuthorizationHeaderMalformed', 'InvalidBucketName'];

    public static function describe(Throwable $error): string
    {
        for ($cause = $error; $cause instanceof Throwable; $cause = $cause->getPrevious()) {
            if ($cause instanceof AwsException) {
                $code = $cause->getAwsErrorCode();

                if (is_string($code) && in_array($code, self::KNOWN, true)) {
                    return __('platform.storage.errors.'.$code);
                }

                if ($cause->getPrevious() instanceof ConnectException) {
                    return __('platform.storage.errors.unreachable');
                }

                $message = $cause->getAwsErrorMessage();

                return trim(($code ?? '').' '.(is_string($message) ? Str::limit($message, 160) : ''));
            }

            if ($cause instanceof ConnectException) {
                return __('platform.storage.errors.unreachable');
            }
        }

        return Str::limit($error->getMessage(), 160);
    }
}
