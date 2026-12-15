<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * An X account through the X API v2, signed with OAuth 1.0a user context: the app's API key and secret, and the
 * account's access token and secret with Read and write permission (from the developer portal).
 */
final readonly class XNetwork implements ChecksConnection, SocialNetwork
{
    public const string KEY = 'x';

    public const string API = 'https://api.x.com/2';

    /** A post's limit; a link always counts as 23 characters, plus the space before it. */
    public const int LIMIT = 280;

    public function __construct(private DriverConfig $config) {}

    public function post(SocialMessage $message): SocialReceipt
    {
        $url = self::API.'/tweets';
        $response = Http::withHeaders(['Authorization' => $this->authorization('POST', $url)])->acceptJson()->timeout(20)
            ->post($url, ['text' => $message->textWithin(self::LIMIT - 24).' '.$message->url]);
        $id = $response->json('data.id');

        if (! $response->successful() || ! is_string($id)) {
            throw new RuntimeException($this->reason($response));
        }

        return new SocialReceipt($id, 'https://x.com/i/status/'.$id);
    }

    public function delete(string $remoteId): void
    {
        $url = self::API.'/tweets/'.rawurlencode($remoteId);
        $response = Http::withHeaders(['Authorization' => $this->authorization('DELETE', $url)])->acceptJson()->timeout(20)->delete($url);

        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException($this->reason($response));
        }
    }

    public function checkConnection(): CheckReport
    {
        $url = self::API.'/users/me';
        $ok = Http::withHeaders(['Authorization' => $this->authorization('GET', $url)])->acceptJson()->timeout(20)->get($url)->successful();

        return new CheckReport([new CheckStep('account', $ok ? CheckStep::PASSED : CheckStep::FAILED)], 'social.steps');
    }

    /** OAuth 1.0a (RFC 5849) HMAC-SHA1 over the method, the address and the oauth parameters (a JSON body is not signed). */
    public function authorization(string $method, string $url, ?string $nonce = null, ?int $timestamp = null): string
    {
        $parameters = [
            'oauth_consumer_key' => $this->config->string('api_key'),
            'oauth_nonce' => $nonce ?? Str::random(32),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => (string) ($timestamp ?? now()->getTimestamp()),
            'oauth_token' => $this->config->string('access_token'),
            'oauth_version' => '1.0',
        ];
        ksort($parameters);
        $query = [];

        foreach ($parameters as $key => $value) {
            $query[] = rawurlencode($key).'='.rawurlencode($value);
        }

        $base = strtoupper($method).'&'.rawurlencode($url).'&'.rawurlencode(implode('&', $query));
        $key = rawurlencode($this->config->string('api_secret')).'&'.rawurlencode($this->config->string('access_secret'));
        $parameters['oauth_signature'] = base64_encode(hash_hmac('sha1', $base, $key, true));
        $header = [];

        foreach ($parameters as $name => $value) {
            $header[] = rawurlencode($name).'="'.rawurlencode($value).'"';
        }

        return 'OAuth '.implode(', ', $header);
    }

    private function reason(Response $response): string
    {
        $error = $response->json('detail') ?? $response->json('title');

        return 'X '.$response->status().(is_string($error) ? ': '.$error : '');
    }
}
