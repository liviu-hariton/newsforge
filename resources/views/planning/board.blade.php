@php
    $tz = config('app.timezone');
    $query = fn (array $extra) => array_filter(['day' => $day->toDateString(), 'desk' => $desk, ...$extra], fn ($v) => $v !== null);
    $titles = ['ideas' => __('planning.columns.ideas'), 'assigned' => __('planning.columns.assigned'), 'progress' => __('planning.columns.progress'), 'filed' => __('planning.columns.filed')];
@endphp
<x-layouts.admin :title="__('planning.title')">
    <x-slot:subtitle>{{ $day->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</x-slot:subtitle>
    <x-slot:actions>
        <a href="{{ route('admin.planning.create', ['day' => $day->toDateString()]) }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('planning.new_idea') }}</a>
    </x-slot:actions>
    <x-flash />

    <div class="nf-planning__toolbar">
        <nav class="nav nav-underline" aria-label="{{ __('planning.days') }}">
            @foreach ($days as $tab)
                <a href="{{ route('admin.planning.board', $query(['day' => $tab->toDateString()])) }}" @class(['nav-link', 'active' => $tab->isSameDay($day)]) @if ($tab->isSameDay($day)) aria-current="page" @endif>
                    {{ $tab->isToday() ? __('planning.today') : $tab->locale(app()->getLocale())->translatedFormat('D j') }}
                </a>
            @endforeach
        </nav>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="day" value="{{ $day->toDateString() }}">
            <label class="visually-hidden" for="desk-filter">{{ __('planning.desk') }}</label>
            <select id="desk-filter" name="desk" class="form-select form-select-sm" onchange="this.form.requestSubmit()">
                <option value="">{{ __('planning.all_desks') }}</option>
                @foreach ($desks as $option)<option value="{{ $option->id }}" @selected($desk === $option->id)>{{ $option->name }}</option>@endforeach
            </select>
            <noscript><button type="submit" class="btn btn-sm">{{ __('planning.filter') }}</button></noscript>
        </form>
    </div>

    <dl class="nf-planning__counts">
        @foreach (['planned', 'filed', 'published', 'photos', 'unassigned'] as $count)
            <div><dt>{{ __('planning.counts.'.$count) }}</dt><dd class="nf-num">{{ $counts[$count] }}</dd></div>
        @endforeach
    </dl>

    @if ($photoless > 0)
        <x-alert tone="warning">{{ trans_choice('planning.photoless', $photoless, ['count' => $photoless]) }}</x-alert>
    @endif

    <div class="nf-planning__board">
        @foreach ($columns as $key => $cards)
            <section class="nf-planning__column" aria-labelledby="col-{{ $key }}">
                <h2 class="nf-planning__heading" id="col-{{ $key }}">{{ $titles[$key] }} <span class="text-secondary nf-num">· {{ count($cards) }}</span></h2>
                @forelse ($cards as $card)
                    @include('planning.card', ['card' => $card, 'deskNames' => $deskNames, 'user' => $user, 'tz' => $tz])
                @empty
                    <p class="nf-planning__empty">{{ __('planning.empty.'.$key) }}</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-layouts.admin>
