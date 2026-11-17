<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http\Controllers;

use App\Modules\Distribution\Seo\LlmsTxt;
use App\Modules\Distribution\Seo\Robots;
use App\Modules\Distribution\Seo\Sitemaps;
use App\Modules\Distribution\Settings\DistributionSettings;
use App\Modules\Platform\Contracts\Newsroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt, sitemaps, llms.txt, TDMRep, security.txt and the IndexNow key,
 * generated from the site (sitemaps cached; the news sitemap for 10
 * minutes). Hosts other than APP_URL's are refused (bootstrap/app.php ›
 * trustHosts), so a forged Host never reaches a cache.
 */
final class CrawlerController
{
    public function robots(Robots $robots): Response
    {
        return response($robots->text(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(LlmsTxt $llms): Response
    {
        return response($llms->text(), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    /** W3C TDMRep: the text-and-data-mining reservation for the whole site. */
    public function tdmrep(DistributionSettings $settings): JsonResponse
    {
        $entry = ['location' => '/', 'tdm-reservation' => $settings->tdmReserved() ? 1 : 0];

        if ($settings->tdmReserved() && $settings->tdm_policy_url !== null) {
            $entry['tdm-policy'] = $settings->tdm_policy_url;
        }

        return response()->json([$entry], 200, ['Content-Type' => 'application/tdmrep+json']);
    }

    /** RFC 9116: where to report a vulnerability in this site. */
    public function security(Newsroom $newsroom): Response
    {
        $contact = config('newsforge.security_contact') ?: $newsroom->identity()->email;
        abort_unless(is_string($contact) && $contact !== '', 404);

        $text = 'Contact: mailto:'.$contact."\n".'Expires: '.now()->addYear()->startOfDay()->toIso8601ZuluString()."\n".'Preferred-Languages: ro, en'."\n".'Canonical: '.url('.well-known/security.txt')."\n";

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The IndexNow key file, proving the pings come from this site. */
    public function indexNowKey(string $key, DistributionSettings $settings): Response
    {
        abort_unless($settings->indexnow && $settings->indexnow_key !== null && hash_equals($settings->indexnow_key, $key), 404);

        return response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function index(Sitemaps $sitemaps): Response
    {
        return $this->xml((string) Cache::remember('sitemap:index', 3600, $sitemaps->index(...)));
    }

    public function news(Sitemaps $sitemaps): Response
    {
        return $this->xml((string) Cache::remember('sitemap:news', 600, $sitemaps->news(...)));
    }

    public function file(string $kind, string $locale, int $page, Sitemaps $sitemaps): Response
    {
        // Only files the index lists are built and cached: nothing a URL invents reaches the cache.
        $name = $kind.'-'.$locale.'-'.$page.'.xml';
        abort_unless(in_array($name, $sitemaps->files(), true), 404);

        $xml = Cache::remember('sitemap:'.$name, 3600, static function () use ($sitemaps, $kind, $locale, $page): string {
            app()->setLocale($locale);

            return $sitemaps->file($kind, $locale, $page) ?? '';
        });

        return $this->xml(is_string($xml) ? $xml : '');
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }
}
