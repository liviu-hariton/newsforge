<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * The stories a reader opened this month: counted server-side for signed-in
 * readers, in a signed cookie for the others (PLAN › Reader revenue). The
 * cookie holds article ids only, never who reads them; re-reading a story
 * does not count again.
 */
final readonly class Meter
{
    public const string COOKIE = 'nf_meter';

    /** Stories remembered in the cookie at most (more than any meter needs). */
    private const int MAX = 60;

    /** @return list<int> the article ids opened this month */
    public function read(Request $request, ?int $readerId): array
    {
        if ($readerId !== null) {
            return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, DB::table('reading_meter')->where('reader_id', $readerId)->where('month', $this->month())->pluck('article_id')->all()));
        }

        return $this->fromCookie($request);
    }

    public function remember(Request $request, Response $response, ?int $readerId, int $articleId): void
    {
        if ($readerId !== null) {
            DB::table('reading_meter')->insertOrIgnore(['reader_id' => $readerId, 'month' => $this->month(), 'article_id' => $articleId]);

            return;
        }

        $ids = $this->fromCookie($request);

        if (in_array($articleId, $ids, true)) {
            return;
        }

        $ids = array_slice([...$ids, $articleId], -self::MAX);
        $payload = base64_encode((string) json_encode(['m' => $this->month(), 'a' => $ids]));
        $response->headers->setCookie(Cookie::create(self::COOKIE, $payload.'.'.$this->sign($payload), now()->endOfMonth()->addDay(), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));
    }

    /** @return list<int> */
    private function fromCookie(Request $request): array
    {
        $value = $request->cookies->get(self::COOKIE);

        if (! is_string($value) || ! str_contains($value, '.')) {
            return [];
        }

        [$payload, $signature] = explode('.', $value, 2);

        if (! hash_equals($this->sign($payload), $signature)) {
            return [];
        }

        $data = json_decode((string) base64_decode($payload, true), true);

        if (! is_array($data) || ($data['m'] ?? null) !== $this->month() || ! is_array($data['a'] ?? null)) {
            return [];
        }

        return array_values(array_filter(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $data['a'])));
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', 'meter|'.$payload, config()->string('app.key'));
    }

    private function month(): string
    {
        return now()->timezone(config()->string('app.timezone'))->format('Y-m');
    }
}
