<?php

declare(strict_types=1);

namespace App\Modules\Ads\Drivers;

use App\Modules\Ads\Contracts\AdServer;
use App\Modules\Ads\Data\AdSlot;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;

/**
 * Google Ad Manager through its publisher tag (GPT): one ad unit per slot,
 * under the newsroom's network path. The tag loads only once the reader
 * agreed to advertising; the unit path is the only thing from settings that
 * reaches the page, and it is checked to be a path.
 */
final readonly class GoogleAdManagerDriver implements AdServer, ChecksConnection
{
    public const string KEY = 'gam';

    public function __construct(private DriverConfig $config) {}

    public function tag(AdSlot $slot, array $targeting): ?string
    {
        $unit = $this->unit();

        if ($unit === null) {
            return null;
        }

        return view('ads.gam', ['unit' => $unit.'/'.$slot->value, 'sizes' => $slot->sizes(), 'id' => 'nf-gpt-'.$slot->value.'-'.bin2hex(random_bytes(3)), 'targeting' => $targeting])->render();
    }

    public function checkConnection(): CheckReport
    {
        return new CheckReport([new CheckStep('unit', $this->unit() !== null ? CheckStep::PASSED : CheckStep::FAILED, $this->unit() ?? '')], 'ads.gam.steps');
    }

    /** "/12345678/gazeta": the network code, then the site's ad unit. */
    private function unit(): ?string
    {
        $unit = rtrim(trim($this->config->string('ad_unit_path')), '/');

        return preg_match('#^/\d{3,20}(/[A-Za-z0-9_.\-]{1,100}){0,4}$#', $unit) === 1 ? $unit : null;
    }
}
