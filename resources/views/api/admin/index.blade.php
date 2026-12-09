@php
    use App\Models\User;
    use App\Enums\Permission;
    $made = session('api_key');
@endphp
<x-layouts.admin :title="__('api.admin.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('api.admin.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('api.admin.intro') }}</x-slot:subtitle>

    <x-flash />

    @if (is_array($made))
        <x-alert tone="success">
            <p class="mb-2">{{ __('api.admin.keys.made', ['name' => $made['name']]) }}</p>
            <div class="input-group">
                <input id="new-api-key" type="text" class="form-control font-monospace" value="{{ $made['plain'] }}" readonly aria-label="{{ $made['name'] }}">
                <button type="button" class="btn" data-nf-copy="#new-api-key" data-nf-copied="{{ __('api.admin.keys.copied') }}">
                    <x-icon name="copy" class="me-1" /><span data-nf-copy-label aria-live="polite">{{ __('api.admin.keys.copy') }}</span>
                </button>
            </div>
        </x-alert>
    @endif

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card mb-3" aria-labelledby="api-keys">
                <div class="card-header">
                    <h2 class="card-title" id="api-keys">{{ __('api.admin.keys.title') }}</h2>
                    <div class="card-actions">
                        <a href="{{ route('admin.api.keys.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('api.admin.keys.new') }}</a>
                    </div>
                </div>
                @if ($keys->isEmpty())
                    <div class="card-body">
                        <x-empty-state icon="key">{{ __('api.admin.keys.none') }}</x-empty-state>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>{{ __('api.admin.keys.name') }}</th>
                                    <th>{{ __('api.admin.keys.owner') }}</th>
                                    <th>{{ __('api.admin.keys.scopes') }}</th>
                                    <th>{{ __('api.admin.keys.last_used') }}</th>
                                    <th>{{ __('api.admin.keys.expires') }}</th>
                                    <th><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($keys as $key)
                                    @php
                                        $owner = $key->tokenable instanceof User ? $key->tokenable : null;
                                        $expired = $key->expires_at !== null && $key->expires_at->isPast();
                                        $scopes = array_values(array_filter((array) $key->abilities, is_string(...)));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-medium">{{ $key->name }}</div>
                                            @if ($owner === null || ! $owner->can(Permission::ApiManage->value))
                                                <x-status-badge tone="warning" class="mt-1">{{ __('api.admin.keys.owner_gone') }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td>{{ $owner?->name ?? '—' }}</td>
                                        <td><span title="{{ implode(', ', $scopes) }}">{{ __('api.admin.keys.scopes_count', ['count' => count($scopes), 'total' => $scopeCount]) }}</span></td>
                                        <td class="text-secondary text-nowrap">{{ $key->last_used_at?->diffForHumans() ?? __('api.admin.keys.never_used') }}</td>
                                        <td class="text-nowrap">
                                            @if ($expired)
                                                <x-status-badge tone="danger">{{ __('api.admin.keys.expired') }}</x-status-badge>
                                            @else
                                                <span class="text-secondary">{{ $key->expires_at?->isoFormat('D MMM YYYY') ?? __('api.admin.keys.never') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <x-delete-button :action="route('admin.api.keys.destroy', $key->id)" :name="$key->name"
                                                :question="__('api.admin.keys.revoke_confirm', ['name' => $key->name])" :confirm="__('api.admin.keys.revoke')" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card" aria-labelledby="api-webhooks">
                <div class="card-header">
                    <h2 class="card-title" id="api-webhooks">{{ __('api.admin.webhooks.title') }}</h2>
                    <div class="card-actions">
                        <a href="{{ route('admin.api.webhooks.create') }}" class="btn"><x-icon name="plus" class="me-1" />{{ __('api.admin.webhooks.new') }}</a>
                    </div>
                </div>
                @if ($webhooks->isEmpty())
                    <div class="card-body">
                        <x-empty-state icon="webhook">{{ __('api.admin.webhooks.none') }}</x-empty-state>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>{{ __('api.admin.webhooks.url') }}</th>
                                    <th>{{ __('api.admin.webhooks.events') }}</th>
                                    <th>{{ __('api.admin.webhooks.status') }}</th>
                                    <th>{{ __('api.admin.webhooks.last_success') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($webhooks as $webhook)
                                    <tr>
                                        <td class="nf-cell-url">
                                            <a href="{{ route('admin.api.webhooks.show', $webhook) }}" class="fw-medium">{{ $webhook->url }}</a>
                                            @if ($webhook->description)<div class="text-secondary small">{{ $webhook->description }}</div>@endif
                                        </td>
                                        <td class="text-secondary">{{ implode(', ', $webhook->events) }}</td>
                                        <td class="text-nowrap">
                                            @if ($webhook->is_active)
                                                <x-status-badge tone="success">{{ __('api.admin.webhooks.on') }}</x-status-badge>
                                            @else
                                                <x-status-badge :tone="$webhook->disabled_at ? 'danger' : 'neutral'">{{ __('api.admin.webhooks.off') }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="text-secondary text-nowrap">{{ $webhook->last_success_at?->diffForHumans() ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="col-12 col-xl-4" aria-labelledby="api-reference">
            <section class="card">
                <div class="card-header"><h2 class="card-title" id="api-reference">{{ __('api.admin.reference') }}</h2></div>
                <div class="card-body">
                    <p class="text-secondary">{{ __('api.admin.reference_text') }}</p>
                    <div class="d-grid gap-2">
                        <a class="btn justify-content-start" href="{{ route('api.v1.openapi', ['lang' => app()->getLocale()]) }}"><x-icon name="api" class="me-2" />{{ __('api.admin.openapi') }}</a>
                        <a class="btn justify-content-start" href="{{ route('api.v1.postman', ['lang' => app()->getLocale()]) }}"><x-icon name="download" class="me-2" />{{ __('api.admin.postman') }}</a>
                    </div>
                    <p class="text-secondary small mt-3 mb-0"><code class="text-break">{{ url('/api/v1') }}</code></p>
                </div>
            </section>
        </aside>
    </div>
</x-layouts.admin>
