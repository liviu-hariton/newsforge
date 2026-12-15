@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('transcripts.title')">
    <x-slot:subtitle>{{ __('transcripts.intro', ['days' => \App\Modules\Transcripts\Console\PruneTranscriptAudioCommand::DAYS]) }}</x-slot:subtitle>
    <x-flash />
    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <form method="GET" action="{{ route('admin.transcripts.index') }}" class="mb-3" role="search">
                <label class="visually-hidden" for="transcripts-q">{{ __('transcripts.search') }}</label>
                <div class="input-group">
                    <input type="search" id="transcripts-q" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('transcripts.search_placeholder') }}">
                    <button type="submit" class="btn">{{ __('transcripts.search') }}</button>
                </div>
            </form>
            @if ($transcripts->isEmpty())
                <div class="card"><div class="card-body"><x-empty-state icon="microphone" :filtered="$search !== ''">{{ __('transcripts.none') }}</x-empty-state></div></div>
            @else
                <div class="card" id="transcripts-list" @if ($working) data-nf-refresh @endif>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead><tr><th>{{ __('transcripts.recording') }}</th><th>{{ __('transcripts.status') }}</th><th class="text-end">{{ __('transcripts.added') }}</th></tr></thead>
                            <tbody>
                                @foreach ($transcripts as $transcript)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.transcripts.show', $transcript) }}">{{ $transcript->title }}</a>
                                            @if ($search !== '' && $transcript->text && ($at = mb_stripos($transcript->text, $search)) !== false)
                                                <div class="text-secondary small">…{{ mb_substr($transcript->text, max(0, $at - 60), 160) }}…</div>
                                            @endif
                                            @if ($transcript->user_id !== auth()->id())<div class="text-secondary small">{{ $transcript->user?->name }}</div>@endif
                                        </td>
                                        <td><x-status-badge :tone="match ($transcript->status) { 'done' => 'success', 'failed' => 'danger', default => 'pending' }">{{ __('transcripts.statuses.'.$transcript->status) }}</x-status-badge></td>
                                        <td class="text-end text-secondary nf-num">{{ $transcript->created_at->timezone($tz)->translatedFormat('j M, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($transcripts->hasPages())<div class="mt-3">{{ $transcripts->links() }}</div>@endif
            @endif
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="transcripts-new">
                <div class="card-header"><h2 class="card-title" id="transcripts-new">{{ __('transcripts.new') }}</h2></div>
                <div class="card-body">
                    @if ($ready)
                        <form method="POST" action="{{ route('admin.transcripts.store') }}" enctype="multipart/form-data">
                            @csrf
                            <x-form.field name="title" :label="__('transcripts.title_field')" :value="old('title')" required maxlength="200" :help="__('transcripts.title_help')" />
                            <x-form.field name="audio" type="file" accept="{{ implode(',', array_keys(\App\Modules\Transcripts\Models\Transcript::AUDIO)) }}" :label="__('transcripts.audio')" required :help="__('transcripts.audio_help', ['mb' => intdiv(\App\Modules\Transcripts\Models\Transcript::MAX_KB, 1024)])" />
                            <x-form.field name="language" type="select" :label="__('transcripts.language')">
                                <option value="">{{ __('transcripts.language_auto') }}</option>
                                @foreach (\App\Modules\Transcripts\Http\Controllers\Admin\TranscriptController::languages() as $code => $name)
                                    <option value="{{ $code }}" @selected(old('language') === $code)>{{ $name }}</option>
                                @endforeach
                            </x-form.field>
                            <x-form.switch name="speakers" :label="__('transcripts.speakers')" :checked="(bool) old('speakers', true)" :help="__('transcripts.speakers_help')" />
                            <button type="submit" class="btn btn-primary"><x-icon name="microphone" :size="18" /> {{ __('transcripts.start') }}</button>
                        </form>
                    @else
                        <p class="mb-0">{{ __('transcripts.not_ready') }}@if ($canSetUp) <a href="{{ route('admin.settings.integrations.index') }}">{{ __('transcripts.set_up') }}</a>@endif</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
