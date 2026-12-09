@php
    use App\Modules\Api\Models\WebhookEndpoint;
    use App\Modules\Api\Webhooks\WebhookEvents;
    $exists = $endpoint->exists;
    $secret = session('webhook_secret');
    $tone = static fn (string $status): string => ['pending' => 'pending', 'delivered' => 'success', 'failed' => 'danger'][$status] ?? 'neutral';
    $title = $exists ? __('api.admin.webhooks.edit') : __('api.admin.webhooks.new');
@endphp
<x-layouts.admin :title="$title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('api.admin.title') => route('admin.api.index'), $exists ? $endpoint->url : $title]" /></x-slot:breadcrumbs>

    <x-flash />

    @if (is_string($secret) && $secret !== '')
        <x-alert tone="success">
            <p class="mb-2"><strong>{{ __('api.admin.webhooks.secret') }}.</strong> {{ __('api.admin.webhooks.secret_text') }}</p>
            <div class="input-group">
                <input id="webhook-secret" type="text" class="form-control font-monospace" value="{{ $secret }}" readonly aria-label="{{ __('api.admin.webhooks.secret') }}">
                <button type="button" class="btn" data-nf-copy="#webhook-secret" data-nf-copied="{{ __('api.admin.keys.copied') }}">
                    <x-icon name="copy" class="me-1" /><span data-nf-copy-label aria-live="polite">{{ __('api.admin.keys.copy') }}</span>
                </button>
            </div>
        </x-alert>
    @endif

    @if ($exists && ! $endpoint->is_active && $endpoint->disabled_at !== null)
        <x-alert tone="warning">{{ __('api.admin.webhooks.switched_off', ['count' => WebhookEndpoint::MAX_FAILURES]) }}</x-alert>
    @endif

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <form method="POST" action="{{ $exists ? route('admin.api.webhooks.update', $endpoint) : route('admin.api.webhooks.store') }}" class="card" novalidate>
                @csrf
                @if ($exists) @method('PUT') @endif
                <div class="card-body">
                    <x-form.field name="url" type="url" :label="__('api.admin.webhooks.url')" :value="$endpoint->url" :help="__('api.admin.webhooks.url_help')" required maxlength="500" placeholder="https://" autocomplete="off" inputmode="url" />
                    <x-form.field name="description" :label="__('api.admin.webhooks.description')" :value="$endpoint->description" maxlength="200" />

                    <fieldset class="mb-3" @if ($errors->has('events')) aria-describedby="events-error" @endif>
                        <legend class="form-label required">{{ __('api.admin.webhooks.events') }}<span class="visually-hidden"> ({{ __('platform.required') }})</span></legend>
                        @foreach (WebhookEvents::SUBSCRIBABLE as $event)
                            <x-form.checkbox name="events[]" :value="$event" :label="$event" :help="WebhookEvents::label($event)" :checked="in_array($event, $endpoint->events ?? [], true)" />
                        @endforeach
                        @error('events')<div class="invalid-feedback d-block" id="events-error">{{ $message }}</div>@enderror
                    </fieldset>

                    <x-form.switch name="is_active" :label="__('api.admin.webhooks.active')" :help="__('api.admin.webhooks.active_help')" :checked="$endpoint->is_active ?? true" />
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    @if ($exists)
                        <button type="submit" form="delete-webhook" class="btn btn-ghost-danger me-auto"><x-icon name="trash" class="me-1" />{{ __('api.admin.webhooks.delete') }}</button>
                    @endif
                    <a href="{{ route('admin.api.index') }}" class="btn btn-link">{{ __('platform.confirm.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('api.admin.webhooks.save') }}</button>
                </div>
            </form>
            @if ($exists)
                <form method="POST" action="{{ route('admin.api.webhooks.destroy', $endpoint) }}" id="delete-webhook" data-confirm="{{ __('api.admin.webhooks.delete_confirm', ['url' => $endpoint->url]) }}" data-confirm-button="{{ __('api.admin.webhooks.delete') }}">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>

        @if ($exists)
            <aside class="col-12 col-xl-4" aria-labelledby="webhook-status">
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title" id="webhook-status">{{ __('api.admin.webhooks.status') }}</h2>
                        <div class="card-actions">
                            @if ($endpoint->is_active)
                                <x-status-badge tone="success">{{ __('api.admin.webhooks.on') }}</x-status-badge>
                            @else
                                <x-status-badge :tone="$endpoint->disabled_at ? 'danger' : 'neutral'">{{ __('api.admin.webhooks.off') }}</x-status-badge>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="text-secondary small">{{ __('api.admin.webhooks.last_success') }}</div>
                        <div title="{{ $endpoint->last_success_at?->isoFormat('D MMM YYYY, HH:mm:ss') }}">{{ $endpoint->last_success_at?->diffForHumans() ?? '—' }}</div>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.api.webhooks.ping', $endpoint) }}">
                            @csrf
                            <button type="submit" class="btn" @disabled(! $endpoint->is_active)><x-icon name="send" class="me-1" />{{ __('api.admin.webhooks.ping') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.api.webhooks.secret', $endpoint) }}" data-confirm="{{ __('api.admin.webhooks.rotate_confirm') }}" data-confirm-button="{{ __('api.admin.webhooks.rotate') }}">
                            @csrf
                            <button type="submit" class="btn"><x-icon name="key" class="me-1" />{{ __('api.admin.webhooks.rotate') }}</button>
                        </form>
                    </div>
                </section>
            </aside>

            <div class="col-12">
                <section class="card" aria-labelledby="webhook-deliveries">
                    <div class="card-header d-block">
                        <h2 class="card-title" id="webhook-deliveries">{{ __('api.admin.webhooks.deliveries') }}</h2>
                        <p class="text-secondary small mb-0 mt-1">{{ __('api.admin.webhooks.deliveries_text') }}</p>
                    </div>
                    @if (count($deliveries) === 0)
                        <div class="card-body"><x-empty-state icon="send">{{ __('api.admin.webhooks.no_deliveries') }}</x-empty-state></div>
                    @else
                        <div class="table-responsive">
                            <table class="table card-table table-vcenter">
                                <thead>
                                    <tr>
                                        <th>{{ __('api.admin.webhooks.event') }}</th>
                                        <th>{{ __('api.admin.webhooks.sent') }}</th>
                                        <th>{{ __('api.admin.webhooks.status') }}</th>
                                        <th>{{ __('api.admin.webhooks.answer') }}</th>
                                        <th class="text-end">{{ __('api.admin.webhooks.attempts') }}</th>
                                        <th><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($deliveries as $delivery)
                                        <tr>
                                            <td><code>{{ $delivery->event }}</code></td>
                                            <td class="text-secondary text-nowrap" title="{{ $delivery->created_at?->isoFormat('D MMM YYYY, HH:mm:ss') }}">{{ $delivery->created_at?->diffForHumans() }}</td>
                                            <td class="text-nowrap"><x-status-badge :tone="$tone($delivery->status)">{{ __('api.admin.webhooks.statuses.'.$delivery->status) }}</x-status-badge></td>
                                            <td class="text-secondary">
                                                @if ($delivery->status === 'delivered')
                                                    {{ $delivery->response_status }}
                                                @elseif ($delivery->error)
                                                    {{ __('api.admin.webhooks.errors.'.$delivery->error, ['status' => $delivery->response_status]) }}@if ($delivery->next_attempt_at)<span class="d-block small">{{ __('api.admin.webhooks.next', ['when' => $delivery->next_attempt_at->diffForHumans()]) }}</span>@endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="text-end nf-num">{{ $delivery->attempts }}</td>
                                            <td class="text-end">
                                                @if ($delivery->status === 'failed')
                                                    <form method="POST" action="{{ route('admin.api.webhooks.retry', [$endpoint, $delivery]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm"><x-icon name="refresh" class="me-1" />{{ __('api.admin.webhooks.retry') }}</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-layouts.admin>
