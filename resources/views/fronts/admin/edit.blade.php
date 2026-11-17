@php($heading = $target ? $target->name : __('fronts.admin.home'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('fronts.menu') => route('admin.fronts.index'), $heading.' ('.strtoupper($front->locale).')']" /></x-slot:breadcrumbs>
    <x-slot:actions>
        <a class="btn" href="{{ $target?->url ?? url('/') }}" target="_blank" rel="noopener">{{ __('fronts.admin.view') }}<x-icon name="external-link" class="ms-1" /></a>
    </x-slot:actions>
    <x-flash />

    @if ($front->slots->isEmpty())
        <x-alert tone="info">{{ __('fronts.admin.empty') }}</x-alert>
    @endif

    @foreach ($front->slots as $slot)
        <section class="card mb-3" aria-labelledby="slot-{{ $slot->id }}">
            <div class="card-header">
                <h2 class="card-title" id="slot-{{ $slot->id }}">{{ $loop->iteration }}. {{ $slot->title ?? $slot->type->label() }}</h2>
                <div class="ms-auto btn-list">
                    <form method="POST" action="{{ route('admin.fronts.slots.move', $slot) }}">@csrf<input type="hidden" name="direction" value="up"><button class="btn btn-icon btn-ghost-secondary" @disabled($loop->first) aria-label="{{ __('fronts.admin.up') }}"><x-icon name="arrow-up" /></button></form>
                    <form method="POST" action="{{ route('admin.fronts.slots.move', $slot) }}">@csrf<input type="hidden" name="direction" value="down"><button class="btn btn-icon btn-ghost-secondary" @disabled($loop->last) aria-label="{{ __('fronts.admin.down') }}"><x-icon name="arrow-down" /></button></form>
                    <x-delete-button :action="route('admin.fronts.slots.destroy', $slot)" :name="$slot->type->label()" :question="__('fronts.admin.confirm_delete_slot')" :confirm="__('fronts.admin.delete_slot')" />
                </div>
            </div>
            <form method="POST" action="{{ route('admin.fronts.slots.update', $slot) }}" class="card-body" novalidate
                  x-data="nfStoryPicker({ url: @js(route('admin.fronts.stories')), locale: @js($front->locale), pinned: @js(array_values(array_map(static fn (int $id) => ['id' => $id, 'headline' => $pinned[$id] ?? '#'.$id], $slot->pinnedIds()))) })">
                @csrf
                @method('PUT')
                <p class="text-secondary small">{{ __('fronts.slot_help.'.$slot->type->value) }}</p>
                <div class="row">
                    <div class="col-md-5"><x-form.field :name="'title'" :id="'title-'.$slot->id" :label="__('fronts.admin.slot_title')" :value="$slot->title" :help="__('fronts.admin.slot_title_help')" /></div>
                    <div class="col-md-2"><x-form.field name="count" :id="'count-'.$slot->id" type="number" min="1" max="24" :label="__('fronts.admin.count')" :value="$slot->count()" class="nf-num" /></div>
                    @if (in_array($slot->type, [\App\Modules\Fronts\Data\SlotType::Grid, \App\Modules\Fronts\Data\SlotType::Latest, \App\Modules\Fronts\Data\SlotType::Category, \App\Modules\Fronts\Data\SlotType::Lead], true))
                        <div class="col-md-5">
                            <x-form.field name="category_id" :id="'category-'.$slot->id" type="select" :label="__('fronts.admin.category')">
                                @unless ($slot->type === \App\Modules\Fronts\Data\SlotType::Category)<option value="">{{ __('fronts.admin.any_category') }}</option>@endunless
                                @foreach ($categories as ['term' => $term, 'depth' => $depth])
                                    <option value="{{ $term->id }}" @selected($slot->setting('category_id') === $term->id)>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>
                                @endforeach
                            </x-form.field>
                        </div>
                    @endif
                    @if ($slot->type === \App\Modules\Fronts\Data\SlotType::Series)
                        <div class="col-md-5">
                            <x-form.field name="topic_id" :id="'topic-'.$slot->id" type="select" :label="__('fronts.admin.topic')">
                                @foreach ($topics as $topic)<option value="{{ $topic->id }}" @selected($slot->setting('topic_id') === $topic->id)>{{ $topic->name }}</option>@endforeach
                            </x-form.field>
                        </div>
                    @endif
                </div>

                @unless (in_array($slot->type, [\App\Modules\Fronts\Data\SlotType::Series, \App\Modules\Fronts\Data\SlotType::MostRead], true))
                    <fieldset class="mb-3">
                        <legend class="form-label">{{ __('fronts.admin.pinned') }}</legend>
                        <ol class="nf-pins">
                            <template x-for="(story, index) in pinned" :key="story.id">
                                <li>
                                    <input type="hidden" name="pinned[]" :value="story.id">
                                    <span x-text="story.headline"></span>
                                    <button type="button" class="btn btn-sm btn-ghost-danger" x-on:click="unpin(index)">{{ __('fronts.admin.unpin') }}</button>
                                </li>
                            </template>
                        </ol>
                        <label class="visually-hidden" :for="'q-{{ $slot->id }}'">{{ __('fronts.admin.search_stories') }}</label>
                        <input id="q-{{ $slot->id }}" type="search" class="form-control" placeholder="{{ __('fronts.admin.search_stories') }}" x-model="query" x-on:input.debounce.300ms="search()" aria-describedby="pinned-help-{{ $slot->id }}">
                        <div class="form-text" id="pinned-help-{{ $slot->id }}">{{ __('fronts.admin.pinned_help') }}</div>
                        <ul class="list-unstyled nf-pin-results" x-show="results.length" x-cloak>
                            <template x-for="story in results" :key="story.id">
                                <li><button type="button" class="btn btn-sm btn-ghost-secondary" x-on:click="pin(story)"><x-icon name="plus" :size="16" class="me-1" /><span x-text="story.headline"></span></button></li>
                            </template>
                        </ul>
                    </fieldset>
                @endunless
                <button type="submit" class="btn">{{ __('fronts.admin.save_slot') }}</button>
            </form>
        </section>
    @endforeach

    <section class="card" aria-labelledby="add-slot">
        <form method="POST" action="{{ route('admin.fronts.slots.store', $front) }}" class="card-body d-flex flex-wrap gap-2 align-items-end">
            @csrf
            <div class="flex-fill">
                <x-form.field name="type" type="select" :label="__('fronts.admin.slot_type')">
                    @foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                </x-form.field>
            </div>
            <button type="submit" class="btn btn-primary mb-3" id="add-slot"><x-icon name="plus" class="me-1" />{{ __('fronts.admin.add_slot') }}</button>
        </form>
    </section>

    @if ($front->slots->isNotEmpty())
        <form method="POST" action="{{ route('admin.fronts.reset', $front) }}" class="mt-3 text-end" data-confirm="{{ __('fronts.admin.confirm_reset') }}" data-confirm-button="{{ __('fronts.admin.reset') }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-ghost-danger">{{ __('fronts.admin.reset') }}</button>
        </form>
    @endif
</x-layouts.admin>
