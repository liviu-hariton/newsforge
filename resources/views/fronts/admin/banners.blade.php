<x-layouts.admin :title="__('fronts.banners.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('fronts.menu') => route('admin.fronts.index'), __('fronts.banners.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('fronts.banners.intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-lg-5">
            <form method="POST" action="{{ route('admin.fronts.banners.store') }}" class="card" novalidate>
                @csrf
                <div class="card-body">
                    <x-form.field name="kind" type="select" :label="__('fronts.banners.kind')">
                        @foreach ($kinds as $kind)<option value="{{ $kind->value }}">{{ $kind->label() }}</option>@endforeach
                    </x-form.field>
                    <x-form.field name="text" :label="__('fronts.banners.text')" maxlength="200" required />
                    <x-form.field name="url" :label="__('fronts.banners.url')" :help="__('fronts.banners.url_help')" class="font-monospace" />
                    <div class="row">
                        <div class="col-6"><x-form.field name="hours" type="number" min="1" max="72" value="2" :label="__('fronts.banners.hours')" class="nf-num" required /></div>
                        <div class="col-6">
                            @if (count($editions) > 1)
                                <x-form.field name="locale" type="select" :label="__('fronts.banners.edition')">@foreach ($editions as $edition)<option value="{{ $edition }}">{{ strtoupper($edition) }}</option>@endforeach</x-form.field>
                            @else
                                <input type="hidden" name="locale" value="{{ $editions[0] }}">
                            @endif
                        </div>
                    </div>
                    @if ($push)
                        <x-form.checkbox name="push" :label="__('push.banner.send')" :help="trans_choice('push.banner.send_help', $pushAudience, ['count' => $pushAudience])" />
                    @endif
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('fronts.banners.show') }}</button></div>
            </form>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="list-group list-group-flush">
                    @forelse ($banners as $banner)
                        <div class="list-group-item d-flex gap-2 align-items-center">
                            <span class="nf-label nf-label--{{ $banner->kind === \App\Modules\Fronts\Data\BannerKind::Breaking ? 'breaking' : ($banner->kind === \App\Modules\Fronts\Data\BannerKind::Live ? 'live' : 'analysis') }}">{{ $banner->kind->label() }}</span>
                            <span class="flex-fill">{{ $banner->text }}<span class="d-block small text-secondary">{{ $banner->isShowing() ? __('fronts.banners.showing', ['time' => $banner->ends_at->timezone(config('app.timezone'))->translatedFormat('j M, H:i')]) : __('fronts.banners.past') }}</span></span>
                            @if ($banner->isShowing())
                                <form method="POST" action="{{ route('admin.fronts.banners.end', $banner) }}">@csrf<button class="btn btn-sm btn-ghost-danger">{{ __('fronts.banners.end') }}</button></form>
                            @endif
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">{{ __('fronts.banners.none') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
