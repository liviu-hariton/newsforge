<?php

declare(strict_types=1);

namespace App\Modules\Platform\Web;

use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Platform\Storage\PublicAddress;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/**
 * PublicWeb over Laravel's HTTP client: each hop's host is resolved and
 * checked by PublicAddress, and curl is pinned to the address checked, so a
 * DNS answer cannot change in between. Redirects are followed here (at most
 * three), never by the client.
 */
final readonly class PinnedWeb implements PublicWeb
{
    private const int HOPS = 3;

    public function __construct(private Http $http, private PublicAddress $addresses) {}

    public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): ?WebResponse
    {
        return $this->fetch($url, $maxBytes, $headers, null);
    }

    public function download(string $url, int $maxBytes): ?WebResponse
    {
        $path = sys_get_temp_dir().'/nf-web-'.bin2hex(random_bytes(12));

        $response = $this->fetch($url, $maxBytes, [], $path);

        if (! $response instanceof WebResponse || ! $response->ok()) {
            File::delete($path);

            return $response instanceof WebResponse ? new WebResponse($response->url, $response->status, $response->headers) : null;
        }

        return $response;
    }

    public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): ?WebResponse
    {
        $pin = $this->addresses->pin($url);

        if ($pin === null) {
            return null;
        }

        try {
            $response = $this->http->withoutRedirecting()->timeout($timeout)->connectTimeout(min(8, $timeout))
                ->withHeaders(['User-Agent' => 'Newsforge', ...$headers])
                ->withOptions($this->options($pin, $maxBytes))
                ->withBody($body, $headers['Content-Type'] ?? 'application/json')
                ->post($url);
        } catch (Throwable) {
            return null;
        }

        return new WebResponse($url, $response->status(), $this->headers($response), $response->body());
    }

    public function delete(string $url, array $headers = [], int $timeout = 10): ?WebResponse
    {
        $pin = $this->addresses->pin($url);

        if ($pin === null) {
            return null;
        }

        try {
            $response = $this->http->withoutRedirecting()->timeout($timeout)->connectTimeout(min(8, $timeout))
                ->withHeaders(['User-Agent' => 'Newsforge', ...$headers])
                ->withOptions($this->options($pin, 65_536))
                ->delete($url);
        } catch (Throwable) {
            return null;
        }

        return new WebResponse($url, $response->status(), $this->headers($response), $response->body());
    }

    public function allows(string $url): bool
    {
        return $this->addresses->pin($url) !== null;
    }

    /**
     * Curl pinned to the address checked, and a body larger than allowed refused, whether announced or not.
     *
     * @param  array{host: string, port: int, ip: string}  $pin
     * @return array<string, mixed>
     */
    private function options(array $pin, int $maxBytes): array
    {
        $ip = str_contains($pin['ip'], ':') ? '['.$pin['ip'].']' : $pin['ip'];

        return [
            'curl' => [CURLOPT_RESOLVE => [$pin['host'].':'.$pin['port'].':'.$ip]],
            'progress' => static function (int|float $expected, int|float $received) use ($maxBytes): void {
                if ($expected > $maxBytes || $received > $maxBytes) {
                    throw new RuntimeException('Response larger than allowed.');
                }
            },
        ];
    }

    /** @param array<string, string> $headers */
    private function fetch(string $url, int $maxBytes, array $headers, ?string $sink): ?WebResponse
    {
        for ($hop = 0; $hop <= self::HOPS; $hop++) {
            $pin = $this->addresses->pin($url);

            if ($pin === null) {
                return null;
            }

            $options = $this->options($pin, $maxBytes);

            if ($sink !== null) {
                $options['sink'] = $sink;
            }

            try {
                $response = $this->http->withoutRedirecting()->timeout(20)->connectTimeout(8)
                    ->withHeaders(['User-Agent' => 'Newsforge', ...$headers])
                    ->withOptions($options)
                    ->get($url);
            } catch (Throwable) {
                return null;
            }

            $location = $response->header('Location');

            if ($response->redirect() && $location !== '') {
                $next = $this->absolute($location, $url);

                // Credentials are for the origin they were given for: never carried to another one.
                if ($this->origin($next) !== $this->origin($url)) {
                    $headers = array_filter($headers, static fn (string $name): bool => ! in_array(strtolower($name), ['authorization', 'cookie', 'proxy-authorization'], true), ARRAY_FILTER_USE_KEY);
                }

                $url = $next;

                continue;
            }

            return new WebResponse($url, $response->status(), $this->headers($response), $sink === null ? $response->body() : '', $sink);
        }

        return null;
    }

    /** @return array<string, string> */
    private function headers(Response $response): array
    {
        $headers = [];

        foreach ($response->headers() as $name => $values) {
            $first = is_array($values) ? ($values[0] ?? '') : $values;
            $headers[strtolower((string) $name)] = is_string($first) ? $first : '';
        }

        return $headers;
    }

    /** scheme://host:port, the unit credentials belong to. */
    private function origin(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower(is_array($parts) ? ($parts['scheme'] ?? '') : '');

        return $scheme.'://'.strtolower(is_array($parts) ? ($parts['host'] ?? '') : '').':'.(is_array($parts) ? ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)) : 0);
    }

    /** A redirect's Location, made absolute against the address that sent it. */
    private function absolute(string $location, string $base): string
    {
        if (preg_match('~^https?://~i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $origin.$dir.'/'.$location;
    }
}
