<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Storage\PublicAddress;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\StorageErrors;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes, reads and deletes a small file on both disks, checks that public
 * media is reachable at the public address and that private files are not.
 * Stops at the first failure; the test files are always removed.
 */
final readonly class TestStorageConnection
{
    public function __construct(private FilesystemManager $disks, private Http $http, private PublicAddress $addresses) {}

    public function handle(S3Connection $connection): CheckReport
    {
        $name = '.newsforge-check-'.Str::lower(Str::random(16)).'.txt';
        $content = 'Newsforge storage check '.Str::random(24);
        $steps = [];
        $written = [];

        try {
            $media = $this->disks->build($connection->mediaDisk());
            $private = $this->disks->build($connection->privateDisk());

            $checks = [
                'write' => static function () use ($media, $name, $content, &$written): void {
                    $media->put($name, $content);
                    $written[] = $media;
                },
                'read' => static fn (): bool => $media->get($name) === $content,
                'public_url' => fn (): CheckStep => $this->publicUrl($connection->publicUrlFor($name), $content),
                'private_write' => static function () use ($private, $name, $content, &$written): bool {
                    $private->put($name, $content);
                    $written[] = $private;

                    return $private->get($name) === $content;
                },
                'private_closed' => fn (): CheckStep => $this->privateClosed($connection, $name, $content),
                'delete' => static function () use ($media, $private, $name, &$written): bool {
                    $media->delete($name);
                    $private->delete($name);
                    $written = [];

                    return ! $media->exists($name) && ! $private->exists($name);
                },
            ];

            foreach ($checks as $step => $check) {
                $steps[] = $this->run($step, $check);

                if (end($steps)->result === CheckStep::FAILED) {
                    break;
                }
            }
        } catch (Throwable $error) {
            $steps[] = new CheckStep('write', CheckStep::FAILED, StorageErrors::describe($error));
        } finally {
            foreach ($written as $disk) {
                rescue(static fn (): bool => $disk->delete($name), report: false);
            }
        }

        return new CheckReport($steps, 'platform.storage.steps');
    }

    private function run(string $step, callable $check): CheckStep
    {
        try {
            $outcome = $check();
        } catch (Throwable $error) {
            return new CheckStep($step, CheckStep::FAILED, StorageErrors::describe($error));
        }

        if ($outcome instanceof CheckStep) {
            return $outcome;
        }

        if ($outcome === false) {
            return new CheckStep($step, CheckStep::FAILED, __('platform.storage.errors.mismatch'));
        }

        return new CheckStep($step, CheckStep::PASSED);
    }

    private function publicUrl(string $url, string $content): CheckStep
    {
        $body = $this->fetch($url);

        if ($body === false) {
            return new CheckStep('public_url', CheckStep::WARNING, __('platform.storage.errors.public_not_checked'));
        }

        // Saving is still allowed: a CDN in front of the bucket may need a moment.
        return $body === $content
            ? new CheckStep('public_url', CheckStep::PASSED)
            : new CheckStep('public_url', CheckStep::WARNING, __('platform.storage.errors.public_unreadable', ['url' => $url]));
    }

    /** A private file must not be readable at the public address. */
    private function privateClosed(S3Connection $connection, string $name, string $content): CheckStep
    {
        if (! $connection->sharesBucket()) {
            return new CheckStep('private_closed', CheckStep::PASSED, __('platform.storage.private_separate'));
        }

        return $this->fetch($connection->exposedUrlFor($name)) === $content
            ? new CheckStep('private_closed', CheckStep::FAILED, __('platform.storage.errors.private_exposed'))
            : new CheckStep('private_closed', CheckStep::PASSED);
    }

    /**
     * The body at a public URL, or null when it did not answer with success.
     * False when the address is not public and was not fetched. Never follows
     * redirects, and connects to the address that was checked.
     */
    private function fetch(string $url): string|false|null
    {
        $pin = $this->addresses->pin($url);

        if ($pin === null) {
            return false;
        }

        $ip = str_contains($pin['ip'], ':') ? '['.$pin['ip'].']' : $pin['ip'];

        try {
            $response = $this->http->withoutRedirecting()->timeout(8)
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [$pin['host'].':'.$pin['port'].':'.$ip]]])
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        return $response->successful() ? $response->body() : null;
    }
}
