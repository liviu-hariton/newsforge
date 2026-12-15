<x-layouts.admin :title="__('fediverse.settings.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('fediverse.settings.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('fediverse.settings.intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-lg-7">
            <form method="POST" action="{{ route('admin.settings.fediverse.update') }}" novalidate>
                @csrf @method('PUT')
                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('fediverse.settings.switch_title') }}</h2></div>
                    <div class="card-body">
                        <x-form.switch name="enabled" :label="__('fediverse.settings.enabled')" :checked="$enabled" :help="__('fediverse.settings.enabled_help')" />
                    </div>
                    <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('fediverse.settings.save') }}</button></div>
                </section>
            </form>

            <section class="card mt-3">
                <div class="card-header"><h2 class="card-title">{{ __('fediverse.settings.accounts_title') }}</h2></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('fediverse.settings.edition') }}</th>
                                <th scope="col">{{ __('fediverse.settings.handle') }}</th>
                                <th scope="col" class="text-end">{{ __('fediverse.settings.followers') }}</th>
                                <th scope="col" class="text-end d-none d-sm-table-cell">{{ __('fediverse.settings.posts') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($accounts as $account)
                                <tr>
                                    <td lang="{{ $account['locale'] }}">{{ __('platform.languages.'.$account['locale']) }}</td>
                                    <td><code>{{ $account['handle'] }}</code></td>
                                    <td class="text-end">{{ \Illuminate\Support\Number::format($account['followers'], locale: app()->getLocale()) }}</td>
                                    <td class="text-end d-none d-sm-table-cell">{{ \Illuminate\Support\Number::format($account['posts'], locale: app()->getLocale()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-secondary small">{{ $enabled ? __('fediverse.settings.accounts_on') : __('fediverse.settings.accounts_off') }}</div>
            </section>
        </div>
        <div class="col-12 col-lg-5">
            <section class="card">
                <div class="card-header"><h2 class="card-title">{{ __('fediverse.settings.sent_title') }}</h2></div>
                <div class="card-body">
                    <ul class="mb-0 ps-3">
                        @foreach (__('fediverse.settings.sent') as $line)
                            <li @class(['mb-1' => ! $loop->last])>{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
