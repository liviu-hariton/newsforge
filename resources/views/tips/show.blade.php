@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('tips.inbox.tip', ['date' => $tip->created_at->timezone($tz)->translatedFormat('j M Y, H:i')])">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('tips.inbox.title') => route('admin.tips.index'), __('tips.inbox.tip', ['date' => $tip->created_at->timezone($tz)->translatedFormat('j M Y')])]" /></x-slot:breadcrumbs>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card">
                <div class="card-body">
                    <p class="small text-secondary">{{ __('tips.inbox.data_note') }}</p>
                    <div style="white-space: pre-wrap">{{ $tip->message }}</div>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card mb-3">
                <div class="card-body">
                    <dl class="nf-facts mb-0">
                        <dt>{{ __('tips.public.name') }}</dt><dd>{{ $tip->name ?? __('tips.inbox.not_given') }}</dd>
                        <dt>{{ __('tips.public.contact') }}</dt><dd>{{ $tip->contact ?? __('tips.inbox.not_given') }}</dd>
                        <dt>{{ __('tips.inbox.edition') }}</dt><dd>{{ strtoupper($tip->locale) }}</dd>
                    </dl>
                </div>
            </section>
            @if ($tip->files->isNotEmpty())
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('tips.inbox.files') }}</h2></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($tip->files as $file)
                            <li class="list-group-item d-flex justify-content-between gap-2"><a href="{{ route('admin.tips.file', [$tip, $file]) }}">{{ $file->name }}</a><span class="text-secondary nf-num">{{ number_format($file->size / 1024, 0, ',', '.') }} KB</span></li>
                        @endforeach
                    </ul>
                    <div class="card-body small text-secondary">{{ __('tips.inbox.files_note') }}</div>
                </section>
            @endif
            <form method="POST" action="{{ route('admin.tips.update', $tip) }}" class="card mb-3">
                @csrf @method('PUT')
                <div class="card-body">
                    <x-form.field name="status" type="select" :label="__('tips.inbox.status')">
                        @foreach ($statuses as $option)<option value="{{ $option }}" @selected($tip->status === $option)>{{ __('tips.statuses.'.$option) }}</option>@endforeach
                    </x-form.field>
                    <button type="submit" class="btn w-100">{{ __('tips.inbox.save') }}</button>
                </div>
            </form>
            @can('tips.manage')
            <form method="POST" action="{{ route('admin.tips.destroy', $tip) }}" data-confirm="{{ __('tips.inbox.delete_confirm') }}" data-confirm-button="{{ __('tips.inbox.delete') }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-ghost-danger w-100">{{ __('tips.inbox.delete') }}</button>
            </form>
            @endcan
        </div>
    </div>
</x-layouts.admin>
