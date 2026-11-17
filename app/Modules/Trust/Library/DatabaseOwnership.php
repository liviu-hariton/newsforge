<?php

declare(strict_types=1);

namespace App\Modules\Trust\Library;

use App\Modules\Trust\Contracts\Ownership;
use App\Modules\Trust\Data\FundingEntry;
use App\Modules\Trust\Data\FundingYear;
use App\Modules\Trust\Data\OwnerEntry;
use App\Modules\Trust\Data\OwnershipDisclosure;
use App\Modules\Trust\Models\Funding;
use App\Modules\Trust\Models\Owner;
use App\Modules\Trust\Settings\OwnershipSettings;
use Carbon\CarbonImmutable;

final readonly class DatabaseOwnership implements Ownership
{
    public function __construct(private OwnershipSettings $settings) {}

    public function disclosure(): OwnershipDisclosure
    {
        $owners = ['direct' => [], 'indirect' => [], 'beneficial' => []];
        $updated = null;

        foreach (Owner::query()->orderBy('position')->orderBy('id')->get() as $owner) {
            $owners[$owner->kind][] = new OwnerEntry($owner->name, $owner->entity, $owner->country, $owner->share === null ? null : (float) $owner->share, $owner->through, $owner->note);
            $updated = $updated === null || $owner->updated_at->greaterThan($updated) ? $owner->updated_at : $updated;
        }

        $years = [];

        foreach (Funding::query()->orderByDesc('year')->orderBy('position')->orderBy('id')->get() as $row) {
            $years[$row->year][$row->source][] = new FundingEntry($row->payer, $row->amount, $row->currency);
            $updated = $updated === null || $row->updated_at->greaterThan($updated) ? $row->updated_at : $updated;
        }

        $funding = [];

        foreach ($years as $year => $sources) {
            $funding[] = new FundingYear($year, $sources['state_advertising'] ?? [], $sources['third_country_advertising'] ?? []);
        }

        return new OwnershipDisclosure(
            direct: $owners['direct'],
            indirect: $owners['indirect'],
            beneficial: $owners['beneficial'],
            funding: $funding,
            registrationNumber: $this->settings->registration_number,
            taxId: $this->settings->tax_id,
            registryUrl: $this->settings->registry_url,
            reviewedOn: $this->settings->reviewed_on === null ? null : CarbonImmutable::parse($this->settings->reviewed_on),
            updatedAt: $updated,
        );
    }
}
