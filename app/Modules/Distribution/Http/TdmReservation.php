<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http;

use App\Modules\Distribution\Settings\DistributionSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * TDMRep in HTTP (DSM Directive Art. 4(3)): every HTML page carries the
 * newsroom's text-and-data-mining reservation as a header, matching
 * /.well-known/tdmrep.json and the meta tag.
 */
final readonly class TdmReservation
{
    public function __construct(private DistributionSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (str_starts_with((string) $response->headers->get('Content-Type', 'text/html'), 'text/html') && ! $request->is('admin', 'admin/*')) {
            $response->headers->set('tdm-reservation', $this->settings->tdmReserved() ? '1' : '0');

            if ($this->settings->tdmReserved() && $this->settings->tdm_policy_url !== null) {
                $response->headers->set('tdm-policy', $this->settings->tdm_policy_url);
            }
        }

        return $response;
    }
}
