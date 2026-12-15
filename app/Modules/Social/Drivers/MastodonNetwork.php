<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A Mastodon account on any server (or any server with Mastodon's API): an access token from Preferences →
 * Development → New application, with the write:statuses scope. Only https servers on public addresses.
 */
final readonly class MastodonNetwork implements ChecksConnection, SocialNetwork
{
    public const string KEY = 'mastodon';

    /** Mastodon's default limit; a link always counts as 23 characters. */
    public const int LIMIT = 500;

    public function __construct(private DriverConfig $config, private PublicWeb $web) {}

    public function post(SocialMessage $message): SocialReceipt
    {
        $response = $this->client()->withHeaders(['Idempotency-Key' => hash('sha256', $message->url)])->asForm()->post($this->server().'/api/v1/statuses', [
            'status' => $message->textWithin(self::LIMIT - 25)."\n\n".$message->url,
            'visibility' => 'public',
            'language' => $message->locale,
        ]);
        $id = $response->json('id');

        if (! $response->successful() || ! is_string($id)) {
            throw new RuntimeException($this->reason($response));
        }

        $url = $response->json('url');

        return new SocialReceipt($id, is_string($url) ? $url : null);
    }

    public function delete(string $remoteId): void
    {
        $response = $this->client()->delete($this->server().'/api/v1/statuses/'.rawurlencode($remoteId));

        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException($this->reason($response));
        }
    }

    public function checkConnection(): CheckReport
    {
        $ok = false;

        try {
            $ok = $this->client()->get($this->server().'/api/v1/accounts/verify_credentials')->successful();
        } catch (RuntimeException) {
        }

        return new CheckReport([new CheckStep('account', $ok ? CheckStep::PASSED : CheckStep::FAILED)], 'social.steps');
    }

    private function server(): string
    {
        $server = rtrim(trim($this->config->string('server')), '/');

        if (! str_starts_with($server, 'https://') || ! $this->web->allows($server)) {
            throw new RuntimeException((string) __('social.errors.server'));
        }

        return $server;
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->config->string('access_token'))->acceptJson()->timeout(20)->withoutRedirecting();
    }

    private function reason(Response $response): string
    {
        $error = $response->json('error');

        return 'Mastodon '.$response->status().(is_string($error) ? ': '.$error : '');
    }
}
