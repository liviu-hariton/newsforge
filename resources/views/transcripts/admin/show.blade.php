@php($tz = config('app.timezone'))
@php($clock = static fn (float $s): string => sprintf('%d:%02d', intdiv((int) $s, 60), (int) $s % 60))
<x-layouts.admin :title="$transcript->title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('transcripts.title') => route('admin.transcripts.index'), $transcript->title]" /></x-slot:breadcrumbs>
    <x-flash />
    @if ($transcript->isWorking())
        <div class="card" id="transcript-status" data-nf-refresh role="status" aria-live="polite">
            <div class="card-body">
                <h2 class="h3 d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm text-secondary" aria-hidden="true"></span>{{ __('transcripts.working_title') }}</h2>
                <p class="text-secondary mb-0">{{ __('transcripts.working') }}</p>
            </div>
        </div>
    @else
        <div id="transcript-status" data-nf-reload></div>
        @if ($transcript->status === \App\Modules\Transcripts\Models\Transcript::FAILED)
            <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center justify-content-between" role="alert">
                <span>{{ __('transcripts.failed', ['reason' => __('transcripts.reasons.'.($transcript->reason ?? 'unexpected'))]) }}</span>
                @if ($transcript->hasAudio())
                    <form method="POST" action="{{ route('admin.transcripts.retry', $transcript) }}">@csrf<button type="submit" class="btn btn-sm">{{ __('transcripts.retry') }}</button></form>
                @endif
            </div>
        @endif
        <div class="row g-3" x-data>
            <div class="col-lg-7">
                @if ($transcript->hasAudio())
                    <div class="card mb-3 nf-transcript__player">
                        <div class="card-body">
                            <audio src="{{ route('admin.transcripts.audio', $transcript) }}" controls preload="metadata" class="w-100" x-ref="player"></audio>
                        </div>
                    </div>
                @endif
                @if ($transcript->segments)
                    <section class="card" aria-labelledby="transcript-passages">
                        <div class="card-header"><h2 class="card-title" id="transcript-passages">{{ __('transcripts.passages') }}</h2></div>
                        <ol class="list-unstyled card-body mb-0 nf-transcript">
                            @foreach ($transcript->segments as $segment)
                                <li class="nf-transcript__line">
                                    @if ($transcript->hasAudio())
                                        <button type="button" class="nf-transcript__time nf-num" x-on:click="$refs.player.currentTime = {{ (float) $segment['start'] }}; $refs.player.play()" aria-label="{{ __('transcripts.play_from', ['time' => $clock((float) $segment['start'])]) }}">{{ $clock((float) $segment['start']) }}</button>
                                    @else
                                        <span class="nf-transcript__time nf-num">{{ $clock((float) $segment['start']) }}</span>
                                    @endif
                                    <div>
                                        @if ($segment['speaker'] !== '')<strong class="nf-transcript__speaker">{{ $transcript->speakerName($segment['speaker']) }}</strong>@endif
                                        <p class="mb-0">{{ $segment['text'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </div>
            <div class="col-lg-5">
                <form method="POST" action="{{ route('admin.transcripts.update', $transcript) }}" class="card mb-3">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <x-form.field name="title" :label="__('transcripts.title_field')" :value="old('title', $transcript->title)" required maxlength="200" />
                        @php($labels = array_values(array_unique(array_filter(array_column($transcript->segments ?? [], 'speaker')))))
                        @foreach ($labels as $label)
                            <x-form.field name="speaker_names[{{ $label }}]" :label="__('transcripts.speaker', ['label' => $label])" :value="old('speaker_names.'.$label, $transcript->speaker_names[$label] ?? '')" maxlength="80" />
                        @endforeach
                        @if ($transcript->status === \App\Modules\Transcripts\Models\Transcript::DONE)
                            <x-form.field name="text" type="textarea" rows="14" :label="__('transcripts.text')" :value="old('text', $transcript->text)" :help="__('transcripts.text_help')" />
                        @endif
                        <button type="submit" class="btn btn-primary">{{ __('transcripts.save') }}</button>
                    </div>
                </form>
                <div class="card mb-3">
                    <div class="card-body">
                        <dl class="nf-facts mb-0">
                            <div><dt>{{ __('transcripts.added') }}</dt><dd class="nf-num">{{ $transcript->created_at->timezone($tz)->translatedFormat('j F Y, H:i') }}@if ($transcript->user) · {{ $transcript->user->name }}@endif</dd></div>
                            @if ($transcript->language)<div><dt>{{ __('transcripts.language') }}</dt><dd>{{ $languages[$transcript->language] ?? $transcript->language }}</dd></div>@endif
                            @if ($transcript->model)<div><dt>{{ __('transcripts.model') }}</dt><dd>{{ $transcript->model }}</dd></div>@endif
                            <div><dt>{{ __('transcripts.recording') }}</dt><dd>
                                @if ($transcript->hasAudio())
                                    {{ \Illuminate\Support\Number::fileSize($transcript->audio_bytes) }} · {{ __('transcripts.audio_until', ['date' => $transcript->created_at->addDays(\App\Modules\Transcripts\Console\PruneTranscriptAudioCommand::DAYS)->timezone($tz)->translatedFormat('j F Y')]) }}
                                @else
                                    {{ __('transcripts.audio_gone') }}
                                @endif
                            </dd></div>
                        </dl>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 text-secondary small">
                    <x-delete-button :action="route('admin.transcripts.destroy', $transcript)" :name="$transcript->title" :question="__('transcripts.delete_question', ['title' => $transcript->title])" :confirm="__('transcripts.delete')" />
                    {{ __('transcripts.delete') }}
                </div>
            </div>
        </div>
    @endif
</x-layouts.admin>
