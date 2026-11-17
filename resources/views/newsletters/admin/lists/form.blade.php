@php($heading = $list->exists ? $list->name : __('newsletters.admin.new_list'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('newsletters.admin.lists') => route('admin.newsletters.lists.index'), $heading]" /></x-slot:breadcrumbs>
    @if ($list->exists)<x-slot:actions><a href="{{ route('admin.newsletters.subscribers.index', $list) }}" class="btn">{{ __('newsletters.admin.subscribers') }}</a></x-slot:actions>@endif
    <x-flash />
    <form method="POST" action="{{ $list->exists ? route('admin.newsletters.lists.update', $list) : route('admin.newsletters.lists.store') }}" novalidate>
        @csrf @if ($list->exists) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-7">
                <section class="card">
                    <div class="card-body">
                        <x-form.field name="name" :label="__('newsletters.admin.name')" :value="$list->name" required maxlength="160" />
                        <x-form.field name="cadence" :label="__('newsletters.admin.cadence')" :value="$list->cadence" :help="__('newsletters.admin.cadence_help')" maxlength="160" />
                        <x-form.field name="description" type="textarea" rows="3" :label="__('newsletters.admin.description')" :value="$list->description" />
                        <div class="row">
                            <div class="col-md-6">
                                <x-form.field name="locale" type="select" :label="__('newsletters.admin.edition')">
                                    @foreach ($editions as $edition)<option value="{{ $edition }}" @selected(old('locale', $list->locale) === $edition)>{{ strtoupper($edition) }}</option>@endforeach
                                </x-form.field>
                            </div>
                            <div class="col-md-6"><x-form.field name="position" type="number" :label="__('newsletters.admin.position')" :value="$list->position ?? 0" min="0" max="999" /></div>
                        </div>
                        <x-form.switch name="is_public" :label="__('newsletters.admin.is_public')" :checked="old('is_public', $list->is_public)" :help="__('newsletters.admin.is_public_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card mb-3" aria-labelledby="list-kind">
                    <div class="card-header"><h2 class="card-title" id="list-kind">{{ __('newsletters.admin.kind') }}</h2></div>
                    <div class="card-body">
                        @foreach (['manual', 'digest'] as $kind)
                            <label class="form-check mb-2">
                                <input type="radio" class="form-check-input" name="kind" value="{{ $kind }}" @checked(old('kind', $list->kind) === $kind)>
                                <span class="form-check-label"><strong>{{ __('newsletters.admin.kinds.'.$kind) }}</strong><span class="d-block small text-secondary">{{ __('newsletters.admin.kind_help.'.$kind) }}</span></span>
                            </label>
                        @endforeach
                        <fieldset class="mt-3">
                            <legend class="form-label">{{ __('newsletters.admin.digest') }}</legend>
                            <div class="row">
                                <div class="col-6"><x-form.field name="send_time" type="time" :label="__('newsletters.admin.send_time')" :value="$list->send_time" /></div>
                                <div class="col-6"><x-form.field name="max_stories" type="number" :label="__('newsletters.admin.max_stories')" :value="$list->max_stories" min="1" max="30" /></div>
                            </div>
                            <span class="form-label">{{ __('newsletters.admin.weekdays') }}</span>
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                @foreach (range(1, 7) as $day)
                                    <label class="form-check form-check-inline m-0"><input type="checkbox" class="form-check-input" name="weekdays[]" value="{{ $day }}" @checked(in_array($day, array_map('intval', (array) old('weekdays', $list->weekdays ?? [1, 2, 3, 4, 5])), true))><span class="form-check-label">{{ \Carbon\CarbonImmutable::now()->startOfWeek()->addDays($day - 1)->translatedFormat('D') }}</span></label>
                                @endforeach
                            </div>
                            <x-form.field name="category_ids[]" id="f-category_ids" type="select" :label="__('newsletters.admin.sections')" :help="__('newsletters.admin.sections_help')" multiple size="6">
                                @foreach ($categories as ['term' => $term, 'depth' => $depth])<option value="{{ $term->id }}" @selected(in_array($term->id, $list->category_ids ?? [], true))>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>@endforeach
                            </x-form.field>
                        </fieldset>
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('newsletters.admin.save') }}</button></div>
            </div>
        </div>
    </form>
    @if ($list->exists)
        <form method="POST" action="{{ route('admin.newsletters.lists.destroy', $list) }}" class="mt-3" data-confirm="{{ __('newsletters.admin.archive_confirm') }}" data-confirm-button="{{ __('newsletters.admin.archive') }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-ghost-danger">{{ __('newsletters.admin.archive') }}</button>
        </form>
    @endif
</x-layouts.admin>
