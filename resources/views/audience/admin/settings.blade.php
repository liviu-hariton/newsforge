<x-layouts.admin :title="__('audience.settings.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('audience.settings.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('audience.settings.intro') }}</x-slot:subtitle>
    <x-flash />
    <form method="POST" action="{{ route('admin.settings.readers.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('audience.settings.accounts_title') }}</h2></div>
                    <div class="card-body">
                        <x-form.switch name="accounts" :label="__('audience.settings.accounts')" :checked="$settings->accounts" :help="__('audience.settings.accounts_help')" />
                        <p class="text-secondary small mb-0">{{ trans_choice('audience.settings.existing', $readers, ['count' => \Illuminate\Support\Number::format($readers, locale: app()->getLocale())]) }}</p>
                        @if ($settings->accounts && $members > 0)
                            <p class="text-secondary small mt-2 mb-0">{{ trans_choice('audience.settings.members_running', $members, ['count' => $members]) }}</p>
                        @endif
                    </div>
                </section>
            </div>
            <div class="col-12 col-lg-5">
                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('audience.settings.off_title') }}</h2></div>
                    <div class="card-body">
                        <ul class="mb-0 ps-3">
                            @foreach (__('audience.settings.off_effects') as $effect)
                                <li @class(['mb-1' => ! $loop->last])>{{ $effect }}</li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            </div>
        </div>
        <div class="mt-3 text-end"><button type="submit" class="btn btn-primary">{{ __('audience.settings.save') }}</button></div>
    </form>
</x-layouts.admin>
