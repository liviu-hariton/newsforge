@php($tz = config('app.timezone'))
<x-layouts.admin :title="$submission->title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('submissions.admin.title') => route('admin.submissions.index'), $submission->title]" /></x-slot:breadcrumbs>
    <x-flash />
    @error('file')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    <div class="row g-3">
        <div class="col-lg-8">
            @foreach ($submission->files as $file)
                <div class="card mb-3">
                    @if ($file->isImage())
                        <img src="{{ route('admin.submissions.file', [$submission, $file]) }}" alt="{{ $submission->title }}" class="card-img-top nf-submission-full">
                    @else
                        <video src="{{ route('admin.submissions.file', [$submission, $file]) }}" controls preload="metadata" class="card-img-top nf-submission-full"></video>
                    @endif
                    <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
                        <dl class="nf-facts mb-0">
                            <div><dt>{{ __('submissions.admin.file') }}</dt><dd>{{ $file->original_name }} · {{ \Illuminate\Support\Number::fileSize($file->bytes) }}</dd></div>
                            @foreach (['camera', 'taken', 'software'] as $fact)
                                @if (isset($file->meta[$fact]))<div><dt>{{ __('submissions.admin.facts.'.$fact) }}</dt><dd>{{ $file->meta[$fact] }}</dd></div>@endif
                            @endforeach
                            @if (isset($file->meta['location']))<div><dt>{{ __('submissions.admin.facts.location') }}</dt><dd>{{ $file->meta['location'] ? __('submissions.admin.facts.yes') : __('submissions.admin.facts.no') }}</dd></div>@endif
                        </dl>
                        @if ($file->isImage())
                            @if ($file->media_id)
                                <span class="badge bg-success-lt"><x-icon name="check" :size="16" /> {{ __('submissions.admin.in_library') }}</span>
                            @elseif ($submission->status !== 'rejected')
                                <form method="POST" action="{{ route('admin.submissions.library', [$submission, $file]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary"><x-icon name="photo" :size="18" /> {{ __('submissions.admin.add') }}</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <p class="text-secondary small nf-num mb-2">{{ $submission->created_at->timezone($tz)->translatedFormat('j F Y, H:i') }}</p>
                    <p class="nf-wire-copy">{{ $submission->description }}</p>
                    <dl class="nf-facts mb-0">
                        @if ($submission->place)<div><dt>{{ __('submissions.admin.place') }}</dt><dd>{{ $submission->place }}</dd></div>@endif
                        @if ($submission->taken_on)<div><dt>{{ __('submissions.admin.taken_on') }}</dt><dd>{{ $submission->taken_on->translatedFormat('j F Y') }}</dd></div>@endif
                        <div><dt>{{ __('submissions.admin.reader') }}</dt><dd>{{ $reader?->name ?? __('submissions.admin.reader_gone') }}@if ($reader) · <a href="mailto:{{ $reader->email }}">{{ $reader->email }}</a>@endif</dd></div>
                        <div><dt>{{ __('submissions.admin.credit') }}</dt><dd>{{ $submission->credit($submission->locale) }}</dd></div>
                        <div><dt>{{ __('submissions.admin.people') }}</dt><dd>{{ __('submissions.admin.people_'.($submission->people_consent === null ? 'none' : ($submission->people_consent ? 'agreed' : 'not_asked'))) }}</dd></div>
                        <div><dt>{{ __('submissions.admin.rights') }}</dt><dd>{{ __('submissions.admin.rights_text', ['date' => $submission->rights_confirmed_at->timezone($tz)->translatedFormat('j F Y, H:i'), 'licence' => $submission->licence]) }}</dd></div>
                    </dl>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.submissions.decide', $submission) }}" class="card mb-3">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 class="card-title">{{ __('submissions.admin.decision') }}</h2>
                    <x-form.field name="status" type="select" :label="__('submissions.admin.status')">
                        @foreach (\App\Modules\Submissions\Models\Submission::STATUSES as $option)
                            <option value="{{ $option }}" @selected(old('status', $submission->status) === $option)>{{ __('submissions.statuses.'.$option) }}</option>
                        @endforeach
                    </x-form.field>
                    <x-form.field name="review_note" type="textarea" rows="3" maxlength="1000" :label="__('submissions.admin.note')" :help="__('submissions.admin.note_help')" :value="$submission->review_note" />
                    <button type="submit" class="btn btn-primary">{{ __('submissions.admin.save') }}</button>
                </div>
            </form>
            <p class="d-flex align-items-center gap-2 text-secondary">
                <x-delete-button :action="route('admin.submissions.destroy', $submission)" :name="$submission->title" :question="__('submissions.admin.delete_confirm')" :confirm="__('submissions.admin.delete')" />
                {{ __('submissions.admin.delete') }}
            </p>
        </div>
    </div>
</x-layouts.admin>
