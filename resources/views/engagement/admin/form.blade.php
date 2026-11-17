@php
    $tz = config('app.timezone');
    $editing = $poll->exists;
    $total = $editing ? (int) $poll->options->sum('votes') : 0;
@endphp
<x-layouts.admin :title="$editing ? __('engagement.admin.edit') : __('engagement.admin.new')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('engagement.admin.title') => route('admin.polls.index'), $editing ? __('engagement.admin.edit') : __('engagement.admin.new')]" /></x-slot:breadcrumbs>
    @if ($editing)
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.polls.close', $poll) }}">@csrf<button type="submit" class="btn">{{ $poll->closed_at ? __('engagement.admin.reopen') : __('engagement.admin.close') }}</button></form>
        </x-slot:actions>
    @endif
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <form method="POST" action="{{ $editing ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" class="card" novalidate>
                @csrf @if ($editing) @method('PUT') @endif
                <div class="card-body">
                    <x-form.field name="question" :label="__('engagement.admin.question')" :value="$poll->question" maxlength="300" required />
                    <x-form.field name="answers" type="textarea" rows="5" :label="__('engagement.admin.answers')" :value="$answers" :help="$voters > 0 ? __('engagement.admin.answers_locked') : __('engagement.admin.answers_help')" required />
                    <x-form.switch name="multiple" :label="__('engagement.admin.multiple')" :checked="$poll->multiple" />
                    <x-form.field name="max_choices" type="number" min="2" max="20" :label="__('engagement.admin.max_choices')" :value="$poll->max_choices" :help="__('engagement.admin.max_choices_help')" />
                    <x-form.field name="results" type="select" :label="__('engagement.admin.results')">
                        @foreach (['after_vote', 'at_close'] as $mode)<option value="{{ $mode }}" @selected($poll->results === $mode)>{{ __('engagement.admin.results_modes.'.$mode) }}</option>@endforeach
                    </x-form.field>
                    <x-form.field name="closes_at" type="datetime-local" :label="__('engagement.admin.closes_at')" :value="$poll->closes_at?->timezone($tz)->format('Y-m-d\TH:i')" :help="__('engagement.admin.closes_help')" />
                    <x-form.field name="locale" type="select" :label="__('engagement.admin.language')">
                        @foreach (config('newsforge.editions.locales') as $code)<option value="{{ $code }}" @selected($poll->locale === $code)>{{ strtoupper($code) }}</option>@endforeach
                    </x-form.field>
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('engagement.admin.save') }}</button></div>
            </form>
        </div>
        @if ($editing)
            <div class="col-12 col-xl-5">
                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('engagement.admin.results_title') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary small">{{ trans_choice('engagement.poll.voters', $voters, ['count' => $voters]) }} · {{ $poll->isOpen() ? __('engagement.admin.open') : __('engagement.admin.closed_state') }}</p>
                        @foreach ($poll->options as $option)
                            @php($pct = $total > 0 ? (int) round($option->votes * 100 / $total) : 0)
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small"><span>{{ $option->label }}</span><span class="nf-num">{{ $option->votes }} · {{ $pct }}%</span></div>
                                <div class="progress progress-sm" role="presentation"><div class="progress-bar" style="width: {{ $pct }}%"></div></div>
                            </div>
                        @endforeach
                        <p class="text-secondary small mb-0">{{ __('engagement.admin.embed_help') }}</p>
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-layouts.admin>
