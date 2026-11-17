<x-layouts.admin :title="__('distribution.settings.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('distribution.settings.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('distribution.settings.intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-lg-7">
            <form method="POST" action="{{ route('admin.settings.seo.update') }}" class="card" novalidate>
                @csrf @method('PUT')
                <div class="card-body">
                    <x-form.switch name="search_bots" :label="__('distribution.settings.search_bots')" :checked="$settings->search_bots" :help="__('distribution.settings.search_bots_help').' '.__('distribution.settings.bots', ['names' => implode(', ', $bots['search'] ?? [])])" />
                    <x-form.switch name="training_bots" :label="__('distribution.settings.training_bots')" :checked="$settings->training_bots" :help="__('distribution.settings.training_bots_help').' '.__('distribution.settings.bots', ['names' => implode(', ', $bots['training'] ?? [])])" />
                    <x-form.field name="tdm_policy_url" type="url" :label="__('distribution.settings.tdm_policy_url')" :value="$settings->tdm_policy_url" :help="__('distribution.settings.tdm_policy_help')" />
                    <x-form.switch name="indexnow" :label="__('distribution.settings.indexnow')" :checked="$settings->indexnow" :help="__('distribution.settings.indexnow_help')" />
                    <x-form.switch name="preferred_sources" :label="__('distribution.settings.preferred_sources')" :checked="$settings->preferred_sources" :help="__('distribution.settings.preferred_sources_help')" />
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('distribution.settings.save') }}</button></div>
            </form>
        </div>
        <div class="col-12 col-lg-5">
            <section class="card">
                <div class="card-body">
                    <h2 class="card-title">{{ __('distribution.settings.files') }}</h2>
                    <ul class="list-unstyled mb-0 font-monospace small">
                        @foreach (['robots.txt', 'sitemap.xml', 'sitemaps/news.xml', 'llms.txt', 'feed', '.well-known/tdmrep.json'] as $file)
                            <li><a href="{{ url($file) }}" target="_blank" rel="noopener">/{{ $file }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
