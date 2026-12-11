{{-- Everything in one PHP block: a one-line PHP directive before a block is swallowed by the block and never runs. --}}
@php
    $heading = __('fronts.menus.title', ['menu' => __('fronts.admin.menu_locations.'.$menu->location), 'edition' => strtoupper($menu->locale)]);
    $targetOptions = function (?string $selected) use ($categories, $topics): string {
        $html = '<optgroup label="'.e(__('fronts.menus.categories')).'">';
        foreach ($categories as ['term' => $term, 'depth' => $depth]) { $v = 'category:'.$term->id; $html .= '<option value="'.$v.'"'.($selected === $v ? ' selected' : '').'>'.e(str_repeat('— ', $depth).$term->name).'</option>'; }
        $html .= '</optgroup><optgroup label="'.e(__('fronts.menus.topics')).'">';
        foreach ($topics as $topic) { $v = 'topic:'.$topic->id; $html .= '<option value="'.$v.'"'.($selected === $v ? ' selected' : '').'>'.e($topic->name).'</option>'; }
        return $html.'</optgroup><option value="url"'.($selected === 'url' ? ' selected' : '').'>'.e(__('fronts.menus.url_target')).'</option>';
    };
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('fronts.menu') => route('admin.fronts.index'), $heading]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('fronts.menus.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="card mb-3">
        <div class="list-group list-group-flush">
            @forelse ($menu->items as $item)
                <form method="POST" action="{{ route('admin.fronts.menus.update', $item) }}" class="list-group-item row g-2 align-items-end" novalidate x-data="{ target: @js($item->target_type ? $item->target_type.':'.$item->target_id : 'url') }">
                    @csrf @method('PUT')
                    <div class="col-md-3"><x-form.field name="label" :id="'label-'.$item->id" :label="__('fronts.menus.label')" :value="$item->label" required /></div>
                    <div class="col-md-3">
                        <div class="mb-3"><label class="form-label" for="target-{{ $item->id }}">{{ __('fronts.menus.target') }}</label>
                        <select id="target-{{ $item->id }}" name="target" class="form-select" x-model="target">{!! $targetOptions($item->target_type ? $item->target_type.':'.$item->target_id : 'url') !!}</select></div>
                    </div>
                    <div class="col-md-3" x-show="target === 'url'"><x-form.field name="url" :id="'url-'.$item->id" :label="__('fronts.menus.url')" :value="$item->url" class="font-monospace" /></div>
                    <div class="col-md-3 d-flex gap-1 mb-3">
                        <button type="submit" class="btn">{{ __('fronts.menus.save') }}</button>
                        <button type="submit" form="move-up-{{ $item->id }}" class="btn btn-icon btn-ghost-secondary" @disabled($loop->first) aria-label="{{ __('fronts.admin.up') }}"><x-icon name="arrow-up" /></button>
                        <button type="submit" form="move-down-{{ $item->id }}" class="btn btn-icon btn-ghost-secondary" @disabled($loop->last) aria-label="{{ __('fronts.admin.down') }}"><x-icon name="arrow-down" /></button>
                        <button type="submit" form="delete-{{ $item->id }}" class="btn btn-icon btn-ghost-danger" aria-label="{{ __('fronts.menus.delete') }}"><x-icon name="trash" /></button>
                    </div>
                </form>
            @empty
                <div class="list-group-item text-secondary">{{ __('fronts.menus.empty') }}</div>
            @endforelse
        </div>
    </div>
    @foreach ($menu->items as $item)
        <form method="POST" action="{{ route('admin.fronts.menus.move', $item) }}" id="move-up-{{ $item->id }}" class="d-none">@csrf<input type="hidden" name="direction" value="up"></form>
        <form method="POST" action="{{ route('admin.fronts.menus.move', $item) }}" id="move-down-{{ $item->id }}" class="d-none">@csrf<input type="hidden" name="direction" value="down"></form>
        <form method="POST" action="{{ route('admin.fronts.menus.destroy', $item) }}" id="delete-{{ $item->id }}" class="d-none">@csrf @method('DELETE')</form>
    @endforeach

    <form method="POST" action="{{ route('admin.fronts.menus.store', ['location' => $menu->location, 'locale' => $menu->locale]) }}" class="card" novalidate x-data="{ target: 'url' }">
        @csrf
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3"><x-form.field name="label" id="new-label" :label="__('fronts.menus.label')" required /></div>
            <div class="col-md-3"><div class="mb-3"><label class="form-label" for="new-target">{{ __('fronts.menus.target') }}</label><select id="new-target" name="target" class="form-select" x-model="target">{!! $targetOptions('url') !!}</select></div></div>
            <div class="col-md-3" x-show="target === 'url'"><x-form.field name="url" id="new-url" :label="__('fronts.menus.url')" class="font-monospace" /></div>
            <div class="col-md-3 mb-3"><button type="submit" class="btn btn-primary">{{ __('fronts.menus.add') }}</button></div>
        </div>
    </form>
</x-layouts.admin>
