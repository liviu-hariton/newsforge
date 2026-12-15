@php
    use App\Modules\Ai\Support\Micros;
    $tone = ['ok' => 'success', 'failed' => 'danger', 'refused' => 'warning'];
    $priceRows = [];
    foreach ($prices as $model => $price) {
        $priceRows[] = ['model' => $model, 'input' => Micros::input($price['input'] ?? 0), 'output' => Micros::input($price['output'] ?? 0)];
    }
    $priceRows = old('prices', $priceRows);
@endphp
<x-layouts.admin :title="__('ai.admin.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('ai.admin.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('ai.admin.intro') }}</x-slot:subtitle>

    <x-flash />

    @if ($integrations === 0)
        <x-alert tone="info">
            {{ __('ai.admin.no_integrations') }}
            <a href="{{ route('admin.settings.integrations.index') }}" class="alert-link ms-1">{{ __('ai.admin.integrations_link') }}</a>
        </x-alert>
    @endif

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card mb-3" aria-labelledby="ai-features">
                <div class="card-header"><h2 class="card-title" id="ai-features">{{ __('ai.admin.features.title') }}</h2></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                            <tr>
                                <th>{{ __('ai.admin.features.feature') }}</th>
                                <th>{{ __('ai.admin.features.state') }}</th>
                                <th>{{ __('ai.admin.features.uses') }}</th>
                                <th class="text-end">{{ __('ai.admin.features.month') }}</th>
                                <th><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.ai.features.edit', $row['feature']->key) }}" class="fw-medium">{{ $row['feature']->label() }}</a>
                                        <div class="text-secondary small">{{ $row['feature']->help() }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($row['available'])
                                            <x-status-badge tone="success">{{ __('ai.admin.features.on') }}</x-status-badge>
                                        @elseif ($row['enabled'])
                                            <x-status-badge tone="warning">{{ __('ai.admin.features.no_provider') }}</x-status-badge>
                                        @else
                                            <x-status-badge tone="neutral">{{ __('ai.admin.features.off') }}</x-status-badge>
                                        @endif
                                    </td>
                                    <td class="text-secondary">
                                        @forelse ($row['routes'] as $index => [$provider, $model])
                                            @if ($index > 0)<span class="small">{{ __('ai.admin.features.then') }}</span>@endif
                                            <span class="text-nowrap"><span class="text-body">{{ $provider }}</span> · <code>{{ $model }}</code></span>
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                    <td class="text-end text-nowrap nf-num">
                                        {{ Micros::format($row['spent'], $currency) }}
                                        @if ($row['monthly'] !== null)<div class="text-secondary small">{{ __('ai.admin.features.of_budget', ['budget' => Micros::format($row['monthly'], $currency)]) }}</div>@endif
                                    </td>
                                    <td class="text-end"><a href="{{ route('admin.ai.features.edit', $row['feature']->key) }}" class="btn btn-sm">{{ __('ai.admin.features.set') }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>


            <form method="POST" action="{{ route('admin.ai.update') }}" class="card" aria-labelledby="ai-prices" novalidate
                  x-data="{ added: [], next: {{ count($priceRows) }} }">
                @csrf
                @method('PUT')
                <div class="card-header d-block">
                    <h2 class="card-title" id="ai-prices">{{ __('ai.admin.prices.title') }}</h2>
                    <p class="text-secondary small mb-0 mt-1">{{ __('ai.admin.prices.text') }}</p>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-4">
                            <x-form.field name="currency" type="select" :label="__('ai.admin.prices.currency')" required>
                                @foreach ($currencies as $code)
                                    <option value="{{ $code }}" @selected(old('currency', $currency) === $code)>{{ $code }}</option>
                                @endforeach
                            </x-form.field>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-vcenter mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('ai.admin.prices.model') }}</th>
                                    <th scope="col">{{ __('ai.admin.prices.input') }} <span class="fw-normal text-secondary text-lowercase">{{ __('ai.admin.prices.per_million') }}</span></th>
                                    <th scope="col">{{ __('ai.admin.prices.output') }} <span class="fw-normal text-secondary text-lowercase">{{ __('ai.admin.prices.per_million') }}</span></th>
                                    <th scope="col"><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
@foreach (array_values($priceRows) as $index => $row)
                                    <tr x-data="{ gone: false }" x-show="!gone">
                                        <td><input type="text" class="form-control font-monospace" name="prices[{{ $index }}][model]" value="{{ $row['model'] ?? '' }}" maxlength="120" aria-label="{{ __('ai.admin.prices.model') }}" autocomplete="off" spellcheck="false" :disabled="gone"></td>
                                        <td><input type="text" class="form-control nf-num" name="prices[{{ $index }}][input]" value="{{ $row['input'] ?? '' }}" inputmode="decimal" maxlength="20" aria-label="{{ __('ai.admin.prices.input') }}" :disabled="gone"></td>
                                        <td><input type="text" class="form-control nf-num" name="prices[{{ $index }}][output]" value="{{ $row['output'] ?? '' }}" inputmode="decimal" maxlength="20" aria-label="{{ __('ai.admin.prices.output') }}" :disabled="gone"></td>
                                        <td class="text-end"><button type="button" class="btn btn-icon btn-ghost-danger" x-on:click="gone = true" aria-label="{{ __('ai.admin.prices.remove', ['model' => $row['model'] ?? '']) }}"><x-icon name="trash" /></button></td>
                                    </tr>
                                @endforeach
                                <template x-for="index in added" :key="index">
                                    <tr>
                                        <td><input type="text" class="form-control font-monospace" :name="`prices[${index}][model]`" maxlength="120" aria-label="{{ __('ai.admin.prices.model') }}" autocomplete="off" spellcheck="false"></td>
                                        <td><input type="text" class="form-control nf-num" :name="`prices[${index}][input]`" inputmode="decimal" maxlength="20" aria-label="{{ __('ai.admin.prices.input') }}"></td>
                                        <td><input type="text" class="form-control nf-num" :name="`prices[${index}][output]`" inputmode="decimal" maxlength="20" aria-label="{{ __('ai.admin.prices.output') }}"></td>
                                        <td></td>
                                    </tr>
                                </template>
                                @if ($priceRows === [])
                                    <tr x-show="added.length === 0"><td colspan="4" class="text-secondary">{{ __('ai.admin.prices.none') }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @foreach ($errors->getMessages() as $key => $messages)
                        @if (str_starts_with($key, 'prices'))<div class="text-danger small mb-2">{{ $messages[0] }}</div>@endif
                    @endforeach
                    <button type="button" class="btn mb-4" x-on:click="added.push(next++)"><x-icon name="plus" class="me-1" />{{ __('ai.admin.prices.add') }}</button>

                    <x-form.field name="style" type="textarea" rows="4" :label="__('ai.admin.style.label')" :value="$style" maxlength="4000" :help="__('ai.admin.style.help')" />
                    <x-form.field name="glossary" type="textarea" rows="5" class="font-monospace" :label="__('content.translate_ai.glossary')" :value="$glossary" maxlength="20000" :help="__('content.translate_ai.glossary_help')" />
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">{{ __('ai.admin.save') }}</button>
                </div>
            </form>
        </div>

        <aside class="col-12 col-xl-4">
            <section class="card mb-3" aria-labelledby="ai-usage">
                <div class="card-header"><h2 class="card-title" id="ai-usage">{{ __('ai.admin.usage.title') }}</h2></div>
                @if ($usage->isEmpty())
                    <div class="card-body text-secondary">{{ __('ai.admin.usage.none') }}</div>
                @else
                    <div class="card-body">
                        @foreach ($rows as $row)
                            @php $line = $usage->get($row['feature']->key); @endphp
                            @continue($line === null)
                            <h3 class="h5 mb-2">{{ $row['feature']->label() }}</h3>
                            <dl class="row mb-3 small">
                                <dt class="col-7 fw-normal text-secondary">{{ __('ai.admin.usage.answered') }}</dt><dd class="col-5 text-end nf-num mb-1">{{ $line->answered }}</dd>
                                <dt class="col-7 fw-normal text-secondary">{{ __('ai.admin.usage.failed') }}</dt><dd class="col-5 text-end nf-num mb-1">{{ $line->failed }}</dd>
                                <dt class="col-7 fw-normal text-secondary">{{ __('ai.admin.usage.refused') }}</dt><dd class="col-5 text-end nf-num mb-1">{{ $line->refused }}</dd>
                                <dt class="col-7 fw-normal text-secondary">{{ __('ai.admin.usage.tokens') }}</dt><dd class="col-5 text-end nf-num mb-1">{{ number_format((int) $line->tokens, 0, ',', '.') }}</dd>
                                <dt class="col-7 fw-normal text-secondary">{{ __('ai.admin.usage.cost') }}</dt><dd class="col-5 text-end nf-num mb-0">{{ Micros::format((int) $line->cost, $currency) }}</dd>
                            </dl>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card" aria-labelledby="ai-providers">
                <div class="card-header"><h2 class="card-title" id="ai-providers">{{ __('ai.admin.providers.title') }}</h2></div>
                <div class="card-body">
                    <p class="text-secondary small">{{ __('ai.admin.providers.text') }}</p>
                    @if ($providers === [])
                        <p class="mb-0">{{ __('ai.admin.providers.none') }}</p>
                    @else
                        <ul class="mb-0">@foreach ($providers as $provider)<li>{{ $provider }}</li>@endforeach</ul>
                    @endif
                </div>
            </section>
        </aside>

        <div class="col-12">
            <section class="card" aria-labelledby="ai-calls">
                    <div class="card-header d-block">
                        <h2 class="card-title" id="ai-calls">{{ __('ai.admin.calls.title') }}</h2>
                        <p class="text-secondary small mb-0 mt-1">{{ __('ai.admin.calls.text') }}</p>
                    </div>
                    @if ($calls->isEmpty())
                        <div class="card-body"><x-empty-state icon="nf-ai">{{ __('ai.admin.usage.none') }}</x-empty-state></div>
                    @else
                        <div class="table-responsive">
                            <table class="table card-table table-vcenter">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai.admin.calls.when') }}</th>
                                        <th>{{ __('ai.admin.calls.feature') }}</th>
                                        <th>{{ __('ai.admin.calls.outcome') }}</th>
                                        <th class="text-end">{{ __('ai.admin.calls.tokens') }}</th>
                                        <th class="text-end">{{ __('ai.admin.calls.cost') }}</th>
                                        <th>{{ __('ai.admin.calls.who') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($calls as $call)
                                        <tr>
                                            <td class="text-secondary text-nowrap" title="{{ $call->created_at->isoFormat('D MMM YYYY, HH:mm:ss') }}">{{ $call->created_at->diffForHumans() }}</td>
                                            <td>
                                                {{ $labels[$call->feature] ?? $call->feature }}
                                                @if ($call->bench)<span class="badge bg-secondary-lt ms-1">{{ __('ai.admin.calls.bench') }}</span>@endif
                                                @if ($call->provider)<div class="text-secondary small">{{ $call->provider }} · <code>{{ $call->model }}</code></div>@endif
                                            </td>
                                            <td class="text-nowrap">
                                                <x-status-badge :tone="$tone[$call->outcome] ?? 'neutral'">{{ __('ai.admin.calls.outcomes.'.$call->outcome) }}</x-status-badge>
                                                @if ($call->reason)<div class="text-secondary small">{{ __('ai.unavailable.'.$call->reason) }}</div>@endif
                                            </td>
                                            <td class="text-end nf-num">{{ number_format($call->input_tokens + $call->output_tokens, 0, ',', '.') }}</td>
                                            <td class="text-end nf-num text-nowrap">{{ $call->cost === null ? '—' : Micros::format($call->cost, $currency) }}</td>
                                            <td class="text-secondary text-nowrap">{{ $call->user?->name ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
        </div>
    </div>
</x-layouts.admin>
