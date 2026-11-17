<x-layouts.admin :title="__('fronts.admin.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('fronts.menu')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('fronts.admin.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-lg-7">
            <section class="card" aria-labelledby="fronts-pages">
                <div class="card-header"><h2 class="card-title" id="fronts-pages">{{ __('fronts.admin.home') }}</h2></div>
                <div class="list-group list-group-flush">
                    @foreach ($editions as $edition)
                        <div class="list-group-item d-flex align-items-center gap-2">
                            <span class="flex-fill">{{ count($editions) > 1 ? __('fronts.admin.home_edition', ['edition' => strtoupper($edition)]) : __('fronts.admin.home') }}</span>
                            @if (in_array('home::'.$edition, $custom, true))<x-stage-badge kind="published">{{ __('fronts.admin.customized') }}</x-stage-badge>@else<x-stage-badge kind="draft">{{ __('fronts.admin.default') }}</x-stage-badge>@endif
                            <a class="btn btn-sm" href="{{ route('admin.fronts.edit', ['kind' => 'home', 'locale' => $edition]) }}">{{ __('fronts.admin.arrange') }}</a>
                        </div>
                    @endforeach
                </div>
                @if ($categories !== [])
                    <div class="card-header border-top"><h2 class="card-title">{{ __('fronts.admin.sections') }}</h2></div>
                    <div class="list-group list-group-flush">
                        @foreach ($categories as ['term' => $term, 'depth' => $depth])
                            <div class="list-group-item d-flex align-items-center gap-2">
                                <span class="flex-fill" style="padding-inline-start: {{ $depth * 1.25 }}rem">{{ $term->name }}</span>
                                @if (in_array('category:'.$term->id.':'.$locale, $custom, true))<x-stage-badge kind="published">{{ __('fronts.admin.customized') }}</x-stage-badge>@else<x-stage-badge kind="draft">{{ __('fronts.admin.default') }}</x-stage-badge>@endif
                                <a class="btn btn-sm" href="{{ route('admin.fronts.edit', ['kind' => 'category', 'locale' => $locale, 'target' => $term->id]) }}">{{ __('fronts.admin.arrange') }}</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12 col-lg-5">
            <section class="card mb-3">
                <div class="card-body">
                    <h2 class="card-title">{{ __('fronts.admin.banner') }}</h2>
                    <p class="text-secondary">{{ __('fronts.banners.intro') }}</p>
                    <a class="btn" href="{{ route('admin.fronts.banners.index') }}">{{ __('fronts.admin.banner') }}</a>
                </div>
            </section>
            <section class="card">
                <div class="card-body">
                    <h2 class="card-title">{{ __('fronts.admin.menus') }}</h2>
                    <p class="text-secondary">{{ __('fronts.menus.intro') }}</p>
                    <ul class="list-unstyled mb-0">
                        @foreach (['main', 'footer'] as $location)
                            @foreach ($editions as $edition)
                                <li><a href="{{ route('admin.fronts.menus.edit', ['location' => $location, 'locale' => $edition]) }}">{{ __('fronts.admin.menu_locations.'.$location) }}@if (count($editions) > 1) ({{ strtoupper($edition) }})@endif</a></li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
