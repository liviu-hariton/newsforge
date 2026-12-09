<x-layouts.admin :title="__('tips.inbox.settings')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('tips.inbox.title') => route('admin.tips.index'), __('tips.inbox.settings')]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ route('admin.tips.settings.save') }}" class="card" style="max-width: 40rem" novalidate>
        @csrf @method('PUT')
        <div class="card-body">
            <x-form.switch name="enabled" :label="__('tips.settings.enabled')" :checked="$settings->enabled" :help="__('tips.settings.enabled_help')" />
            <x-form.field name="signal" :label="__('tips.settings.signal')" :value="$settings->signal" :help="__('tips.settings.signal_help')" />
            <x-form.field name="securedrop" :label="__('tips.settings.securedrop')" :value="$settings->securedrop" :help="__('tips.settings.securedrop_help')" />
            <x-form.field name="retention_days" type="number" min="7" max="730" :label="__('tips.settings.retention')" :value="$settings->retention_days" :suffix="__('tips.settings.days')" :help="__('tips.settings.retention_help')" />
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('tips.inbox.save') }}</button></div>
    </form>
</x-layouts.admin>
