<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use RuntimeException;

/**
 * A Mastodon account on any server (or any server with Mastodon's API): an access token from Preferences →
 * Development → New application, with the write:statuses scope. The server is the newsroom's choice, so every call
 * goes through PublicWeb: https, public addresses only, the checked address pinned, no redirects.
 */
final readonly class MastodonNetwork implements ChecksConnection, SocialNetwork
{
    public const string KEY = 'mastodon';

    /** Mastodon's default limit; a link always counts as 23 characters. */
    public const int LIMIT = 500;

    public function __construct(private DriverConfig $config, private PublicWeb $web) {}

    public function post(SocialMessage $message): SocialReceipt
    {
        $response = $this->web->post($this->server().'/api/v1/statuses', http_build_query([
            'status' => $message->textWithin(self::LIMIT - 25)."\n\n".$message->url,
            'visibility' => 'public',
            'language' => $message->locale,
        ]), [...$this->headers(), 'Content-Type' => 'application/x-www-form-urlencoded', 'Idempotency-Key' => hash('sha256', $message->url)], 20);
        $json = $response?->json() ?? [];
        $id = $json['id'] ?? null;

        if (! $response instanceof WebResponse || ! $response->ok() || ! is_string($id)) {
            throw new RuntimeException($this->reason($response));
        }

        $url = $json['url'] ?? null;

        return new SocialReceipt($id, is_string($url) ? $url : null);
    }

    public function delete(string $remoteId): void
    {
        $response = $this->web->delete($this->server().'/api/v1/statuses/'.rawurlencode($remoteId), $this->headers(), 20);

        if (! $response instanceof WebResponse || (! $response->ok() && $response->status !== 404)) {
            throw new RuntimeException($this->reason($response));
        }
    }

    public function checkConnection(): CheckReport
    {
        try {
            $ok = $this->web->get($this->server().'/api/v1/accounts/verify_credentials', 1_000_000, $this->headers())?->ok() === true;
        } catch (RuntimeException) {
            $ok = false;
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

    /** @return array<string, string> */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer '.$this->config->string('access_token'), 'Accept' => 'application/json'];
    }

    private function reason(?WebResponse $response): string
    {
        $error = $response?->json()['error'] ?? null;

        return 'Mastodon '.($response->status ?? 'unreachable').(is_string($error) ? ': '.$error : '');
    }
}
