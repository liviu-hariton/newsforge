<x-layouts.auth :title="__('platform.install.crawlers.title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.crawlers.text') }}</p>
    <form method="POST" action="{{ route('install.crawlers.save') }}" novalidate>
        @csrf
        <x-form.switch name="search_bots" :label="__('distribution.settings.search_bots')" :checked="$searchBots" :help="__('distribution.settings.search_bots_help').' '.__('distribution.settings.bots', ['names' => implode(', ', $bots['search'] ?? [])])" />
        <x-form.switch name="training_bots" :label="__('distribution.settings.training_bots')" :checked="$trainingBots" :help="__('distribution.settings.training_bots_help').' '.__('distribution.settings.bots', ['names' => implode(', ', $bots['training'] ?? [])])" />
        <x-form.field name="tdm_policy_url" type="url" :label="__('distribution.settings.tdm_policy_url')" :value="$tdmPolicyUrl" :help="__('distribution.settings.tdm_policy_help')" placeholder="https://" maxlength="500" />
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</button>
    </form>
    @include('platform.install.back')
</x-layouts.auth>
