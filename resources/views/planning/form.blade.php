@php
    $editing = $item->exists;
    $heading = $editing ? $item->title : __('planning.new_idea');
    $tz = config('app.timezone');
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('planning.title') => route('admin.planning.board', array_filter(['day' => $item->day?->toDateString()])), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.planning.update', $item) : route('admin.planning.store') }}" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="title" :label="__('planning.fields.title')" :value="$item->title" maxlength="300" required autofocus />
                        <x-form.field name="angle" type="textarea" rows="4" :label="__('planning.fields.angle')" :value="$item->angle" :help="__('planning.fields.angle_help')" />
                        <div class="row">
                            <div class="col-md-6">
                                <x-form.field name="desk_id" type="select" :label="__('planning.fields.desk')">
                                    <option value="">—</option>
                                    @foreach ($desks as $desk)<option value="{{ $desk->id }}" @selected((int) old('desk_id', $item->desk_id) === $desk->id)>{{ $desk->name }}</option>@endforeach
                                </x-form.field>
                            </div>
                            <div class="col-md-6">
                                <x-form.field name="format" type="select" :label="__('planning.fields.format')">
                                    @foreach ($formats as $format)<option value="{{ $format->value }}" @selected(old('format', $item->format?->value) === $format->value)>{{ $format->label() }}</option>@endforeach
                                </x-form.field>
                            </div>
                            <div class="col-md-4"><x-form.field name="day" type="date" :label="__('planning.fields.day')" :value="$item->day?->toDateString()" :help="__('planning.fields.day_help')" /></div>
                            <div class="col-md-4"><x-form.field name="due_at" type="datetime-local" :label="__('planning.fields.due_at')" :value="$item->due_at?->timezone($tz)->format('Y-m-d\TH:i')" class="nf-num" /></div>
                            <div class="col-md-4"><x-form.field name="length" :label="__('planning.fields.length')" :value="$item->length" placeholder="800 w" maxlength="40" /></div>
                            <div class="col-12">
                                <x-form.field name="event_id" type="select" :label="__('planning.fields.event')" :help="__('planning.fields.event_help')">
                                    <option value="">{{ __('planning.no_event') }}</option>
                                    @foreach ($events as $event)<option value="{{ $event->id }}" @selected((int) old('event_id', $item->event_id) === $event->id)>{{ $event->startsAt?->timezone($tz)->translatedFormat('j M, H:i') }} · {{ $event->title }}@if ($event->place) · {{ $event->place }}@endif</option>@endforeach
                                </x-form.field>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card mb-3" aria-labelledby="assign-title">
                    <div class="card-header"><h2 class="card-title" id="assign-title">{{ __('planning.assignment') }}</h2></div>
                    <div class="card-body">
                        @if ($canAssign)
                            <x-form.field name="assignee_id" type="select" :label="__('planning.fields.assignee')" :help="__('planning.fields.assignee_help')">
                                <option value="">{{ __('planning.nobody') }}</option>
                                @foreach ($staff as $person)<option value="{{ $person->id }}" @selected((int) old('assignee_id', $item->assignee_id) === $person->id)>{{ $person->name }}</option>@endforeach
                            </x-form.field>
                        @elseif ($item->assignee_id)
                            <p class="mb-3">{{ __('planning.fields.assignee') }}: <strong>{{ $item->assignee?->name }}</strong></p>
                        @endif
                        <x-form.switch name="needs_photo" :label="__('planning.fields.needs_photo')" :checked="old('needs_photo', $item->needs_photo)" />
                        @if ($canAssign)
                            <x-form.field name="photographer_id" type="select" :label="__('planning.fields.photographer')">
                                <option value="">{{ __('planning.nobody') }}</option>
                                @foreach ($staff as $person)<option value="{{ $person->id }}" @selected((int) old('photographer_id', $item->photographer_id) === $person->id)>{{ $person->name }}</option>@endforeach
                            </x-form.field>
                        @endif
                        <x-form.field name="photo_note" :label="__('planning.fields.photo_note')" :value="$item->photo_note" maxlength="300" />
                    </div>
                </section>
                @if ($story)
                    <p class="small">{{ __('planning.story_link') }} <a href="{{ $story->editUrl }}">{{ $story->headline }}</a></p>
                @endif
                <div class="nf-sticky-actions d-flex flex-column gap-2">
                    <button type="submit" class="btn btn-primary w-100">{{ __('planning.save') }}</button>
                    @if ($editing && ! $item->article_id)
                        <button type="submit" form="spike-form" class="btn btn-ghost-danger w-100">{{ __('planning.spike') }}</button>
                    @endif
                </div>
            </div>
        </div>
    </form>
    @if ($editing && ! $item->article_id)
        <form method="POST" action="{{ route('admin.planning.spike', $item) }}" id="spike-form" data-confirm="{{ __('planning.spike_confirm') }}" data-confirm-button="{{ __('planning.spike') }}">@csrf</form>
    @endif
</x-layouts.admin>
