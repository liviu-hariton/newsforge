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
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A Bluesky account: its handle and an app password (Settings → Privacy and security → App passwords), never the
 * account password. Posts carry the story as a link card.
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
        $response = Http::withToken($session['token'])->acceptJson()->timeout(20)->post($this->service().'/xrpc/com.atproto.repo.createRecord', [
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
        ]);
        $uri = $response->json('uri');

        if (! $response->successful() || ! is_string($uri)) {
            throw new RuntimeException($this->reason($response));
        }

        $key = substr($uri, (int) strrpos($uri, '/') + 1);

        return new SocialReceipt($key, 'https://bsky.app/profile/'.$session['did'].'/post/'.$key);
    }

    public function delete(string $remoteId): void
    {
        $session = $this->session();
        $response = Http::withToken($session['token'])->acceptJson()->timeout(20)->post($this->service().'/xrpc/com.atproto.repo.deleteRecord', [
            'repo' => $session['did'],
            'collection' => 'app.bsky.feed.post',
            'rkey' => $remoteId,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->reason($response));
        }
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
        $response = Http::acceptJson()->timeout(20)->post($this->service().'/xrpc/com.atproto.server.createSession', [
            'identifier' => ltrim(trim($this->config->string('handle')), '@'),
            'password' => $this->config->string('app_password'),
        ]);
        $token = $response->json('accessJwt');
        $did = $response->json('did');

        if (! $response->successful() || ! is_string($token) || ! is_string($did)) {
            throw new RuntimeException($this->reason($response));
        }

        return ['token' => $token, 'did' => $did];
    }

    /** The account's server: Bluesky's own unless the newsroom gave its own (https, on a public address). */
    private function service(): string
    {
        $service = rtrim(trim($this->config->string('service')), '/');

        return $service !== '' && str_starts_with($service, 'https://') && $this->web->allows($service) ? $service : self::SERVICE;
    }

    private function reason(Response $response): string
    {
        $error = $response->json('message') ?? $response->json('error');

        return 'Bluesky '.$response->status().(is_string($error) ? ': '.$error : '');
    }
}
