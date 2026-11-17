<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Throwable;

/*
| No Typesense server in the tests: a Guzzle handler plays the server, answering
| by method and path and recording every request, so the driver's requests and
| its reading of the answers are both checked.
*/
final class FakeTypesense
{
    /** @var list<array{method: string, path: string, query: array<mixed>, body: string}> */
    public array $requests = [];

    /** @param array<string, callable(RequestInterface): (Response|Throwable)|Response|Throwable> $routes "METHOD /path" or "METHOD host/path" (wildcards allowed) => answer */
    public function __construct(public array $routes) {}

    public function client(): Guzzle
    {
        return new Guzzle(['handler' => function (RequestInterface $request): mixed {
            parse_str($request->getUri()->getQuery(), $query);
            $route = $request->getMethod().' '.$request->getUri()->getPath();
            $hosted = $request->getMethod().' '.$request->getUri()->getHost().$request->getUri()->getPath();
            $this->requests[] = ['method' => $request->getMethod(), 'path' => $request->getUri()->getPath(), 'query' => $query, 'body' => (string) $request->getBody()];
            $answer = new Response(404, [], '{"message":"Not Found"}');

            foreach ($this->routes as $pattern => $candidate) {
                if (fnmatch($pattern, $route) || fnmatch($pattern, $hosted)) {
                    $answer = $candidate;

                    break;
                }
            }

            $answer = is_callable($answer) ? $answer($request) : $answer;

            return $answer instanceof Response ? Create::promiseFor($answer) : Create::rejectionFor($answer);
        }]);
    }

    /** @return list<array<string, mixed>> the searches of each multi_search request */
    public function searches(): array
    {
        $searches = [];

        foreach ($this->requests as $request) {
            if ($request['path'] === '/multi_search') {
                $decoded = json_decode($request['body'], true);
                $searches = [...$searches, ...(is_array($decoded) && is_array($decoded['searches'] ?? null) ? $decoded['searches'] : [])];
            }
        }

        return $searches;
    }
}
