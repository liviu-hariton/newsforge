<?php

declare(strict_types=1);

namespace App\Modules\Trust\Http\Controllers;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Trust\Actions\SaveOwnership;
use App\Modules\Trust\Http\Requests\OwnershipRequest;
use App\Modules\Trust\Models\Funding;
use App\Modules\Trust\Models\Owner;
use App\Modules\Trust\Settings\OwnershipSettings;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Trust → Ownership and funding: the EMFA Art. 6 disclosure. */
final class OwnershipController
{
    public function edit(OwnershipSettings $settings, Newsroom $newsroom, Pages $pages): View
    {
        $owners = Owner::query()->orderBy('position')->orderBy('id')->get()
            ->map(static fn (Owner $owner): array => ['kind' => $owner->kind, 'name' => $owner->name, 'entity' => $owner->entity, 'country' => $owner->country ?? '', 'share' => $owner->share === null ? '' : rtrim(rtrim($owner->share, '0'), '.'), 'through' => $owner->through ?? '', 'note' => $owner->note ?? ''])
            ->all();
        $funding = Funding::query()->orderByDesc('year')->orderBy('position')->orderBy('id')->get()
            ->map(static fn (Funding $row): array => ['year' => (string) $row->year, 'source' => $row->source, 'payer' => $row->payer ?? '', 'amount' => (string) Money::ofMinor($row->amount, $row->currency)->getAmount(), 'currency' => $row->currency])
            ->all();

        return view('trust.ownership', [
            'owners' => old('owners', $owners),
            'funding' => old('funding', $funding),
            'settings' => $settings,
            'identity' => $newsroom->identity(),
            'page' => $pages->trustLinks()['ownership'] ?? null,
            'currency' => config()->string('newsforge.currency'),
        ]);
    }

    public function update(OwnershipRequest $request, SaveOwnership $save): RedirectResponse
    {
        /** @var list<array<string, mixed>> $owners */
        $owners = $request->array('owners');
        /** @var list<array<string, mixed>> $funding */
        $funding = $request->array('funding');

        $save->handle(array_values($owners), array_values($funding), [
            'registration_number' => $request->string('registration_number')->value() ?: null,
            'tax_id' => $request->string('tax_id')->value() ?: null,
            'registry_url' => $request->string('registry_url')->value() ?: null,
            'reviewed_on' => $request->string('reviewed_on')->value() ?: null,
        ]);

        return to_route('admin.trust.ownership.edit')->with('status', __('trust.ownership.saved'));
    }
}
