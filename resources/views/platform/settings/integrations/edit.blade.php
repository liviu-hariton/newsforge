<x-layouts.admin :title="$definition->name">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.integrations.title') => route('admin.settings.integrations.index'), $definition->name]" />
    </x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $definition->family->label() }}@if ($definition->demo) · {{ __('platform.integrations.demo_note') }}@endif</x-slot:subtitle>

    <x-flash />
    @if ($report)
        <x-check-report :report="$report" class="mb-3" id="integration-report" :title="__('platform.integrations.report')" :passed="__('platform.integrations.report_passed')" :failed="__('platform.integrations.report_failed')" />
    @endif

    <form method="POST" action="{{ route('admin.settings.integrations.update', [$definition->family->value, $definition->key]) }}" novalidate>
        @csrf
        @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-xl-8 col-xxl-9">
                <section class="card" aria-labelledby="integration-credentials">
                    <div class="card-header"><h2 class="card-title" id="integration-credentials">{{ __('platform.integrations.credentials') }}</h2></div>
                    <div class="card-body">
                        @if ($definition->fields === [])
                            <p class="text-secondary mb-0">{{ __('platform.integrations.no_credentials') }}</p>
                        @else
                            <div class="row">
                                @foreach ($definition->fields as $field)
                                    <div class="col-lg-6">
                                        @if ($field->type === \App\Modules\Platform\Data\CredentialField::SWITCH)
                                            <x-form.switch :name="'credentials['.$field->key.']'" :label="__($field->label)" :checked="(bool) ($integration->credentials[$field->key] ?? false)" :help="$field->help ? __($field->help) : null" />
                                        @elseif ($field->type === \App\Modules\Platform\Data\CredentialField::SECRET)
                                            @php($has = in_array($field->key, $stored, true))
                                            <x-form.field :name="'credentials['.$field->key.']'" type="password" :label="__($field->label)" class="font-monospace" autocomplete="new-password" :required="$field->required && ! $has"
                                                :placeholder="$has ? __('platform.integrations.saved_placeholder') : null" :help="$field->help ? __($field->help) : null" />
                                            @if ($has)
                                                <x-form.checkbox :name="'clear['.$field->key.']'" :label="__('platform.integrations.clear')" class="mt-n2" />
                                            @endif
                                        @elseif ($field->type === \App\Modules\Platform\Data\CredentialField::TEXTAREA)
                                            <x-form.field :name="'credentials['.$field->key.']'" type="textarea" rows="4" :label="__($field->label)" :value="$integration->credentials[$field->key] ?? ''" class="font-monospace" spellcheck="false" :required="$field->required" :help="$field->help ? __($field->help) : null" />
                                        @else
                                            <x-form.field :name="'credentials['.$field->key.']'" :type="$field->type === 'number' ? 'number' : 'text'" step="any" :label="__($field->label)" :value="$integration->credentials[$field->key] ?? ''" autocomplete="off" :required="$field->required" :help="$field->help ? __($field->help) : null" />
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <div class="mb-0">
                            <span class="form-label">{{ $callback ? __('platform.integrations.callback') : __('platform.integrations.webhook') }}</span>
                            <code class="d-block text-break">{{ $webhook }}</code>
                            <span class="form-text">{{ $callback ? __('platform.integrations.callback_help') : __('platform.integrations.webhook_help') }}</span>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-4 col-xxl-3">
                <section class="card" aria-labelledby="integration-state">
                    <div class="card-header"><h2 class="card-title" id="integration-state">{{ __('platform.integrations.state') }}</h2></div>
                    <div class="card-body">
                        <x-form.switch name="is_enabled" :label="__('platform.integrations.enabled_switch')" :checked="$integration->is_enabled" :help="__('platform.integrations.enabled_help')" />
                        <x-form.switch name="is_default" :label="__('platform.integrations.default_switch')" :checked="$integration->is_default" :help="__('platform.integrations.default_help_generic')" />
                        @if ($definition->sandbox)
                            <x-form.switch name="sandbox" :label="__('platform.integrations.sandbox_switch')" :checked="$integration->sandbox" :help="__('platform.integrations.sandbox_help')" />
                        @endif
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.settings.integrations.index') }}" class="btn btn-ghost-secondary">{{ __('platform.confirm.cancel') }}</a>
                        <button type="submit" class="btn btn-primary">{{ __('platform.integrations.save') }}</button>
                    </div>
                </section>
            </div>
        </div>
    </form>

    @if ($testable && $integration->exists)
        <form method="POST" action="{{ route('admin.settings.integrations.test', [$definition->family->value, $definition->key]) }}" class="mt-3">
            @csrf
            <button type="submit" class="btn"><x-icon name="plug-connected" class="me-1" />{{ __('platform.integrations.test') }}</button>
            <span class="form-text ms-2">{{ __('platform.integrations.test_help') }}</span>
        </form>
    @endif
</x-layouts.admin>
