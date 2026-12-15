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
 * A Bluesky account: its handle and an app password (Settings → Privacy and security → App passwords), never the
 * account password. Posts carry the story as a link card. The server may be the newsroom's own, so every call goes
 * through PublicWeb: public addresses only, the checked address pinned, no redirects.
 */
final readonly class BlueskyNetwork implements ChecksConnection, SocialNetwork
{
    public const string KEY = 'bluesky';

    public const string SERVICE = 'https://bsky.social';

    public const int LIMIT = 300;

    public function __construct(private DriverConfig $config, private PublicWeb $web) {}

    public function post(SocialMessage $message): SocialReceipt
    {
        $session = $this->session();
        $json = $this->call('com.atproto.repo.createRecord', [
            'repo' => $session['did'],
            'collection' => 'app.bsky.feed.post',
            'record' => [
                '$type' => 'app.bsky.feed.post',
                'text' => $message->textWithin(self::LIMIT),
                'createdAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                'langs' => [$message->locale],
                'embed' => [
                    '$type' => 'app.bsky.embed.external',
                    'external' => ['uri' => $message->url, 'title' => $message->headline, 'description' => (string) $message->standfirst],
                ],
            ],
        ], $session['token']);
        $uri = $json['uri'] ?? null;

        if (! is_string($uri)) {
            throw new RuntimeException('Bluesky: no post address in the answer');
        }

        $key = substr($uri, (int) strrpos($uri, '/') + 1);

        return new SocialReceipt($key, 'https://bsky.app/profile/'.$session['did'].'/post/'.rawurlencode($key));
    }

    public function delete(string $remoteId): void
    {
        $session = $this->session();
        $this->call('com.atproto.repo.deleteRecord', ['repo' => $session['did'], 'collection' => 'app.bsky.feed.post', 'rkey' => $remoteId], $session['token']);
    }

    public function checkConnection(): CheckReport
    {
        try {
            $this->session();
            $ok = true;
        } catch (RuntimeException) {
            $ok = false;
        }

        return new CheckReport([new CheckStep('account', $ok ? CheckStep::PASSED : CheckStep::FAILED)], 'social.steps');
    }

    /** @return array{token: string, did: string} */
    private function session(): array
    {
        $json = $this->call('com.atproto.server.createSession', [
            'identifier' => ltrim(trim($this->config->string('handle')), '@'),
            'password' => $this->config->string('app_password'),
        ]);
        $token = $json['accessJwt'] ?? null;
        $did = $json['did'] ?? null;

        if (! is_string($token) || ! is_string($did) || ! str_starts_with($did, 'did:')) {
            throw new RuntimeException('Bluesky: the sign-in was not accepted');
        }

        return ['token' => $token, 'did' => $did];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<mixed>
     */
    private function call(string $method, array $body, ?string $token = null): array
    {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];

        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        $response = $this->web->post($this->service().'/xrpc/'.$method, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $headers, 20, 262_144);

        if (! $response instanceof WebResponse || ! $response->ok()) {
            throw new RuntimeException($this->reason($response));
        }

        return $response->json() ?? [];
    }

    /** The account's server: Bluesky's own unless the newsroom gave its own https address. */
    private function service(): string
    {
        $service = rtrim(trim($this->config->string('service')), '/');

        return $service !== '' && str_starts_with($service, 'https://') ? $service : self::SERVICE;
    }

    private function reason(?WebResponse $response): string
    {
        $json = $response?->json() ?? [];
        $error = $json['message'] ?? $json['error'] ?? null;

        return 'Bluesky '.($response->status ?? 'unreachable').(is_string($error) ? ': '.$error : '');
    }
}
