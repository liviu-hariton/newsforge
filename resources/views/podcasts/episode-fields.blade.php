{{-- An episode's fields, for the add and edit forms. --}}
@php($tz = config('app.timezone'))
<div x-data="nfAudioDuration">
    <x-form.field name="title" id="{{ $prefix }}-title" :label="__('podcasts.episode.title_field')" :value="$episode?->title" maxlength="200" required />
    <x-form.field name="audio" id="{{ $prefix }}-audio" type="file" accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/aac,.mp3,.m4a" :label="$episode ? __('podcasts.episode.audio_replace') : __('podcasts.episode.audio')" :required="! $episode" :help="$episode ? __('podcasts.episode.audio_current', ['size' => \Illuminate\Support\Number::fileSize($episode->audio_bytes, 1), 'duration' => $episode->duration() ?? '—']) : __('podcasts.episode.audio_help')" x-on:change="read($event)" />
    <div class="row">
        <div class="col-sm-4"><x-form.field name="duration" id="{{ $prefix }}-duration" :label="__('podcasts.episode.duration')" :value="$episode?->duration()" maxlength="9" class="nf-num" inputmode="numeric" x-ref="duration" :help="__('podcasts.episode.duration_help')" /></div>
        <div class="col-sm-4"><x-form.field name="season" id="{{ $prefix }}-season" type="number" min="1" max="9999" :label="__('podcasts.episode.season')" :value="$episode?->season" class="nf-num" /></div>
        <div class="col-sm-4"><x-form.field name="number" id="{{ $prefix }}-number" type="number" min="1" max="9999" :label="__('podcasts.episode.number')" :value="$episode?->number" class="nf-num" /></div>
    </div>
    <x-form.field name="description" id="{{ $prefix }}-description" type="textarea" rows="5" :label="__('podcasts.episode.description')" :value="$episode?->description" maxlength="10000" required :help="__('podcasts.episode.description_help')" />
    <div class="row">
        <div class="col-sm-6">
            <x-form.field name="episode_type" id="{{ $prefix }}-type" type="select" :label="__('podcasts.episode.episode_type')">
                @foreach (['full', 'trailer', 'bonus'] as $type)<option value="{{ $type }}" @selected(old('episode_type', $episode?->episode_type ?? 'full') === $type)>{{ __('podcasts.episode.types.'.$type) }}</option>@endforeach
            </x-form.field>
        </div>
        <div class="col-sm-6"><x-form.field name="article_id" id="{{ $prefix }}-article" type="number" min="1" :label="__('podcasts.episode.article')" :value="$episode?->article_id" class="nf-num" :help="__('podcasts.episode.article_help')" /></div>
    </div>
    <x-form.field name="published_at" id="{{ $prefix }}-published" type="datetime-local" :label="__('podcasts.episode.published_at')" :value="$episode?->published_at?->timezone($tz)->format('Y-m-d\TH:i') ?? ($episode ? null : now($tz)->format('Y-m-d\TH:i'))" :help="__('podcasts.episode.published_at_help')" />
    <x-form.switch name="explicit" id="{{ $prefix }}-explicit" :label="__('podcasts.episode.explicit')" :checked="(bool) $episode?->explicit" />
</div>
