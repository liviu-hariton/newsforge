@php
    $kinds = ['direct', 'indirect', 'beneficial'];
    $rows = array_values(array_map(static fn (array $row, int $i): array => [...$row, '_id' => 'o'.$i], $owners, array_keys($owners)));
    $years = array_values(array_map(static fn (array $row, int $i): array => [...$row, '_id' => 'f'.$i], $funding, array_keys($funding)));
    $entities = collect(App\Modules\Trust\Models\Owner::ENTITIES)->mapWithKeys(static fn (string $e): array => [$e => __('trust.ownership.entities.'.$e)])->all();
    $sources = collect(App\Modules\Trust\Models\Funding::SOURCES)->mapWithKeys(static fn (string $s): array => [$s => __('trust.ownership.sources.'.$s)])->all();
@endphp
<x-layouts.admin :title="__('trust.ownership.title')">
    <x-slot:subtitle>{{ __('trust.ownership.intro') }}</x-slot:subtitle>
    <x-flash />
    @if ($errors->any())<x-alert tone="danger">{{ __('trust.ownership.invalid') }}</x-alert>@endif

    <form method="POST" action="{{ route('admin.trust.ownership.update') }}" novalidate
          x-data="{
              owners: @js($rows),
              funding: @js($years),
              errors: @js($errors->getMessages()),
              next: 0,
              addOwner(kind) { this.owners.push({ _id: 'n' + this.next++, kind, name: '', entity: kind === 'beneficial' ? 'person' : 'company', country: '', share: '', through: '', note: '' }); this.$nextTick(() => this.$el.querySelector('[data-new]:last-of-type input')?.focus()); },
              addYear() { this.funding.unshift({ _id: 'n' + this.next++, year: String(new Date().getFullYear() - 1), source: 'state_advertising', payer: '', amount: '0', currency: @js($currency) }); },
              error(key) { return (this.errors[key] || [])[0] || ''; },
              count(kind) { return this.owners.filter(o => o.kind === kind).length; },
          }">
        @csrf @method('PUT')

        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                @foreach ($kinds as $kind)
                    <section class="card mb-3" aria-labelledby="owners-{{ $kind }}">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title" id="owners-{{ $kind }}">{{ __('trust.ownership.kinds.'.$kind) }}</h2>
                                <p class="card-subtitle mb-0">{{ __('trust.ownership.kinds_help.'.$kind) }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="text-secondary mb-0" x-show="count(@js($kind)) === 0">{{ __('trust.ownership.none_yet') }}</p>
                            <template x-for="(owner, i) in owners" :key="owner._id">
                                <template x-if="owner.kind === @js($kind)">
                                    <div class="nf-repeat-row" data-new>
                                        <input type="hidden" :name="`owners[${i}][kind]`" :value="owner.kind">
                                        <div class="row g-2 align-items-start">
                                            <div class="{{ $kind === 'beneficial' ? 'col-md-4' : 'col-md-5' }}">
                                                <label class="form-label small" :for="`o-${owner._id}-name`">{{ __('trust.ownership.fields.name') }}</label>
                                                <input class="form-control" :class="error(`owners.${i}.name`) && 'is-invalid'" :id="`o-${owner._id}-name`" :name="`owners[${i}][name]`" x-model="owner.name" maxlength="200" required>
                                                <div class="invalid-feedback" x-text="error(`owners.${i}.name`)"></div>
                                            </div>
                                            @if ($kind !== 'beneficial')
                                                <div class="col-6 col-md-3">
                                                    <label class="form-label small" :for="`o-${owner._id}-entity`">{{ __('trust.ownership.fields.entity') }}</label>
                                                    <select class="form-select" :id="`o-${owner._id}-entity`" :name="`owners[${i}][entity]`" x-model="owner.entity">
                                                        @foreach ($entities as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                                    </select>
                                                </div>
                                            @else
                                                <input type="hidden" :name="`owners[${i}][entity]`" value="person">
                                            @endif
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small" :for="`o-${owner._id}-country`">{{ __('trust.ownership.fields.country') }}</label>
                                                <input class="form-control text-uppercase" :class="error(`owners.${i}.country`) && 'is-invalid'" :id="`o-${owner._id}-country`" :name="`owners[${i}][country]`" x-model="owner.country" maxlength="2" placeholder="RO" autocomplete="off">
                                                <div class="invalid-feedback" x-text="error(`owners.${i}.country`)"></div>
                                            </div>
                                            @if ($kind !== 'beneficial')
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small" :for="`o-${owner._id}-share`">{{ __('trust.ownership.fields.share') }}</label>
                                                    <div class="input-group">
                                                        <input class="form-control" :class="error(`owners.${i}.share`) && 'is-invalid'" :id="`o-${owner._id}-share`" :name="`owners[${i}][share]`" x-model="owner.share" inputmode="decimal">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                    <div class="invalid-feedback d-block" x-text="error(`owners.${i}.share`)"></div>
                                                </div>
                                            @endif
                                            <div class="{{ $kind === 'beneficial' ? 'col-md-4' : 'col-md-10' }}">
                                                @if ($kind === 'indirect')
                                                    <label class="form-label small" :for="`o-${owner._id}-through`">{{ __('trust.ownership.fields.through') }}</label>
                                                    <input class="form-control" :id="`o-${owner._id}-through`" :name="`owners[${i}][through]`" x-model="owner.through" maxlength="200">
                                                @else
                                                    <label class="form-label small" :for="`o-${owner._id}-note`">{{ __('trust.ownership.notes.'.$kind) }}</label>
                                                    <input class="form-control" :id="`o-${owner._id}-note`" :name="`owners[${i}][note]`" x-model="owner.note" maxlength="300">
                                                @endif
                                            </div>
                                            <div class="col-md-2 align-self-end">
                                                <button type="button" class="btn btn-ghost-danger w-100 nf-repeat-row__remove" @click="owners.splice(i, 1)"><x-icon name="trash" :size="18" class="me-1" />{{ __('trust.ownership.remove') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </template>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn" @click="addOwner(@js($kind))"><x-icon name="plus" :size="18" class="me-1" />{{ __('trust.ownership.add.'.$kind) }}</button>
                        </div>
                    </section>
                @endforeach

                <section class="card mb-3" aria-labelledby="funding-heading">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="funding-heading">{{ __('trust.ownership.funding') }}</h2>
                            <p class="card-subtitle mb-0">{{ __('trust.ownership.funding_help') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-secondary mb-0" x-show="funding.length === 0">{{ __('trust.ownership.no_funding') }}</p>
                        <template x-for="(row, i) in funding" :key="row._id">
                            <div class="nf-repeat-row">
                                <div class="row g-2 align-items-start">
                                    <div class="col-4 col-md-2">
                                        <label class="form-label small" :for="`f-${row._id}-year`">{{ __('trust.ownership.fields.year') }}</label>
                                        <input class="form-control nf-num" :class="error(`funding.${i}.year`) && 'is-invalid'" :id="`f-${row._id}-year`" :name="`funding[${i}][year]`" x-model="row.year" inputmode="numeric" maxlength="4">
                                        <div class="invalid-feedback" x-text="error(`funding.${i}.year`)"></div>
                                    </div>
                                    <div class="col-8 col-md-4">
                                        <label class="form-label small" :for="`f-${row._id}-source`">{{ __('trust.ownership.fields.source') }}</label>
                                        <select class="form-select" :id="`f-${row._id}-source`" :name="`funding[${i}][source]`" x-model="row.source">
                                            @foreach ($sources as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small" :for="`f-${row._id}-payer`">{{ __('trust.ownership.fields.payer') }}</label>
                                        <input class="form-control" :id="`f-${row._id}-payer`" :name="`funding[${i}][payer]`" x-model="row.payer" maxlength="200">
                                    </div>
                                    <div class="col-8 col-md-4">
                                        <label class="form-label small" :for="`f-${row._id}-amount`">{{ __('trust.ownership.fields.amount') }}</label>
                                        <input class="form-control nf-num text-end" :class="error(`funding.${i}.amount`) && 'is-invalid'" :id="`f-${row._id}-amount`" :name="`funding[${i}][amount]`" x-model="row.amount" inputmode="decimal">
                                        <div class="invalid-feedback" x-text="error(`funding.${i}.amount`)"></div>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <label class="form-label small" :for="`f-${row._id}-currency`">{{ __('trust.ownership.fields.currency') }}</label>
                                        <input class="form-control text-uppercase" :class="error(`funding.${i}.currency`) && 'is-invalid'" :id="`f-${row._id}-currency`" :name="`funding[${i}][currency]`" x-model="row.currency" maxlength="3" autocomplete="off">
                                    </div>
                                    <div class="col-md-2 offset-md-4 align-self-end">
                                        <button type="button" class="btn btn-ghost-danger w-100" @click="funding.splice(i, 1)"><x-icon name="trash" :size="18" class="me-1" />{{ __('trust.ownership.remove') }}</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn" @click="addYear()"><x-icon name="plus" :size="18" class="me-1" />{{ __('trust.ownership.add_funding') }}</button>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-4">
                <section class="card mb-3" aria-labelledby="where-heading">
                    <div class="card-body">
                        <h2 class="card-title" id="where-heading">{{ __('trust.ownership.where') }}</h2>
                        @if ($page)
                            <p class="mb-0">{{ __('trust.ownership.shown_on') }} <a href="{{ $page['url'] }}" target="_blank" rel="noopener">{{ $page['title'] }}</a>.</p>
                        @else
                            <p>{{ __('trust.ownership.no_page') }}</p>
                            <a class="btn" href="{{ route('admin.content.pages.create', ['role' => 'ownership']) }}"><x-icon name="plus" :size="18" class="me-1" />{{ __('trust.ownership.create_page') }}</a>
                        @endif
                    </div>
                </section>

                <section class="card mb-3" aria-labelledby="legal-heading">
                    <div class="card-header"><h2 class="card-title" id="legal-heading">{{ __('trust.ownership.legal') }}</h2></div>
                    <div class="card-body">
                        <dl class="nf-facts mb-3">
                            <dt>{{ __('trust.ownership.legal_name') }}</dt><dd>{{ $identity->legalName ?? $identity->name }}</dd>
                            @if ($identity->address)<dt>{{ __('trust.ownership.address') }}</dt><dd>{{ $identity->address }}</dd>@endif
                            @if ($identity->email)<dt>{{ __('trust.ownership.email') }}</dt><dd>{{ $identity->email }}</dd>@endif
                            @if ($identity->phone)<dt>{{ __('trust.ownership.phone') }}</dt><dd>{{ $identity->phone }}</dd>@endif
                        </dl>
                        <p class="form-text mt-0">{{ __('trust.ownership.identity_help') }}</p>
                        <x-form.field name="registration_number" :label="__('trust.ownership.fields.registration_number')" :value="$settings->registration_number" placeholder="J40/1234/2020" />
                        <x-form.field name="tax_id" :label="__('trust.ownership.fields.tax_id')" :value="$settings->tax_id" />
                        <x-form.field name="registry_url" type="url" :label="__('trust.ownership.fields.registry_url')" :value="$settings->registry_url" :help="__('trust.ownership.registry_help')" />
                        <x-form.field name="reviewed_on" type="date" :label="__('trust.ownership.fields.reviewed_on')" :value="$settings->reviewed_on" :help="__('trust.ownership.reviewed_help')" />
                    </div>
                </section>

                <div class="nf-sticky-actions">
                    <button type="submit" class="btn btn-primary w-100">{{ __('trust.ownership.save') }}</button>
                </div>
            </div>
        </div>
    </form>
</x-layouts.admin>
