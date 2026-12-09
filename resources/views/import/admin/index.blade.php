@php
    $source = old('source', 'wxr');
    $tone = static fn (string $status): string => ['queued' => 'pending', 'running' => 'info', 'done' => 'success', 'failed' => 'danger', 'cancelled' => 'neutral'][$status] ?? 'neutral';
    $number = static fn (int $n): string => number_format($n, 0, ',', '.');
@endphp
<x-layouts.admin :title="__('import.admin.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('import.admin.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('import.admin.intro') }}</x-slot:subtitle>

    <x-flash />
    @error('source')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            @if ($active)
                <section class="card" aria-labelledby="import-running">
                    <div class="card-body d-flex align-items-start gap-3">
                        <x-icon name="clock" :size="24" class="text-primary flex-shrink-0 mt-1" />
                        <div class="flex-fill">
                            <h2 class="card-title mb-1" id="import-running">{{ __('import.admin.running') }}</h2>
                            <p class="text-secondary mb-3">{{ __('import.admin.running_text', ['when' => $active->created_at?->diffForHumans()]) }}</p>
                            <a class="btn btn-primary" href="{{ route('admin.import.show', $active) }}">{{ __('import.admin.follow') }}</a>
                        </div>
                    </div>
                </section>
            @else
                <form method="POST" action="{{ route('admin.import.store') }}" enctype="multipart/form-data" class="card" novalidate x-data="{ source: @js($source) }">
                    @csrf
                    <div class="card-header"><h2 class="card-title">{{ __('import.admin.start') }}</h2></div>
                    <div class="card-body">
                        <fieldset class="mb-4">
                            <legend class="form-label">{{ __('import.admin.where') }}</legend>
                            <div class="row g-3">
                                @foreach (['wxr' => 'file-text', 'rest' => 'world'] as $option => $icon)
                                    <div class="col-12 col-lg-6">
                                        <label class="form-selectgroup-item w-100 h-100">
                                            <input type="radio" name="source" value="{{ $option }}" class="form-selectgroup-input" x-model="source" @checked($source === $option)>
                                            <span class="form-selectgroup-label d-flex align-items-start gap-3 p-3 h-100 text-start">
                                                <span class="form-selectgroup-check flex-shrink-0 mt-1"></span>
                                                <span>
                                                    <span class="d-flex align-items-center gap-2 fw-semibold text-body"><x-icon :name="$icon" :size="20" />{{ __('import.admin.sources.'.$option) }}</span>
                                                    <span class="d-block text-secondary fw-normal mt-1">{{ __('import.admin.source_help.'.$option) }}</span>
                                                </span>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="row">
                            <div class="col-lg-8">
                                <div x-show="source === 'wxr'" @if ($source !== 'wxr') x-cloak @endif>
                                    <x-form.field name="file" type="file" accept=".xml,text/xml,application/xml" :label="__('import.admin.file')" :help="__('import.admin.file_help', ['size' => $maxUpload])" required />
                                </div>
                                <div x-show="source === 'rest'" @if ($source !== 'rest') x-cloak @endif>
                                    <x-form.field name="site" type="url" inputmode="url" autocomplete="url" spellcheck="false" placeholder="https://" :label="__('import.admin.site')" :help="__('import.admin.site_help')" required />
                                </div>
                            </div>
                            @if (count($editions) > 1)
                                <div class="col-lg-4">
                                    <x-form.field name="locale" type="select" :label="__('import.admin.edition')" :help="__('import.admin.edition_help')" required>
                                        @foreach ($editions as $edition)<option value="{{ $edition }}" @selected(old('locale', $default) === $edition)>{{ strtoupper($edition) }}</option>@endforeach
                                    </x-form.field>
                                </div>
                            @else
                                <input type="hidden" name="locale" value="{{ $default }}">
                            @endif
                        </div>

                        <fieldset>
                            <legend class="form-label">{{ __('import.admin.what') }}</legend>
                            @foreach (['media', 'comments', 'redirects', 'pages'] as $option)
                                <x-form.switch :name="$option" :label="__('import.admin.options.'.$option)" :help="__('import.admin.options_help.'.$option)" :checked="true" />
                            @endforeach
                            <div x-show="source === 'wxr'" @if ($source !== 'wxr') x-cloak @endif>
                                <x-form.switch name="drafts" :label="__('import.admin.options.drafts')" :help="__('import.admin.options_help.drafts')" />
                            </div>
                        </fieldset>
                    </div>
                    <div class="card-footer d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><x-icon name="upload" :size="18" class="me-1" />{{ __('import.admin.submit') }}</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="import-how">
                <div class="card-header"><h2 class="card-title" id="import-how">{{ __('import.admin.how') }}</h2></div>
                <ul class="list-group list-group-flush">
                    @foreach (__('import.admin.how_steps') as $step)
                        <li class="list-group-item d-flex gap-2"><x-icon name="check" :size="18" class="text-secondary flex-shrink-0 mt-1" /><span>{{ $step }}</span></li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="col-12">
            <section class="card" aria-labelledby="import-past">
                <div class="card-header"><h2 class="card-title" id="import-past">{{ __('import.admin.past') }}</h2></div>
                @if ($runs->isEmpty())
                    <div class="card-body"><p class="text-secondary mb-0">{{ __('import.admin.none') }}</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead><tr><th>{{ __('import.admin.when') }}</th><th>{{ __('import.admin.source') }}</th><th>{{ __('import.admin.status') }}</th><th>{{ __('import.admin.brought') }}</th><th><span class="visually-hidden">{{ __('import.admin.details') }}</span></th></tr></thead>
                            <tbody>
                                @foreach ($runs as $run)
                                    <tr>
                                        <td class="text-nowrap"><time datetime="{{ $run->created_at?->toIso8601String() }}">{{ $run->created_at?->isoFormat('D MMM YYYY, HH:mm') }}</time></td>
                                        <td class="text-nowrap">{{ $run->site !== null && ! str_starts_with($run->site, 'wxr-') ? preg_replace('~^https?://~', '', $run->site) : __('import.admin.export_file') }}</td>
                                        <td><x-status-badge :tone="$tone($run->status)">{{ __('import.statuses.'.$run->status) }}</x-status-badge></td>
                                        <td class="text-secondary" style="min-width: 16rem">
                                            {{ collect(['posts', 'pages', 'media', 'comments'])->filter(fn (string $key): bool => ($run->counts[$key] ?? 0) > 0)->map(fn (string $key): string => $number($run->counts[$key]).' '.mb_strtolower(__('import.counts.'.$key)))->implode(' · ') ?: '—' }}
                                        </td>
                                        <td class="text-end"><a href="{{ route('admin.import.show', $run) }}">{{ __('import.admin.details') }}<span class="visually-hidden"> #{{ $run->id }}</span></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
