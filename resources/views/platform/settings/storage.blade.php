@php($chosen = old('driver', $driver->value))
<x-layouts.admin :title="__('platform.storage.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.storage.title')]" />
    </x-slot:breadcrumbs>

    <x-flash />
    @error('storage')<x-alert tone="danger">{{ $message }}</x-alert>@enderror
    <div class="row"><p class="col-xl-8 text-secondary mb-4">{{ __('platform.storage.intro') }}</p></div>

    <div class="row row-cards">
        <div class="col-12 col-xl-8 col-xxl-9">
            <form method="POST" action="{{ route('admin.settings.storage.update') }}" class="card" id="storage-form" novalidate x-data="{ driver: @js($chosen) }">
                @csrf
                <div class="card-body">
                    <fieldset class="mb-4">
                        <legend class="form-label">{{ __('platform.storage.where') }}</legend>
                        <div class="row g-3">
                            @foreach ($drivers as $option)
                                <div class="col-12 col-lg-6">
                                    <label class="form-selectgroup-item w-100 h-100">
                                        <input type="radio" name="driver" value="{{ $option->value }}" class="form-selectgroup-input" x-model="driver" @checked($chosen === $option->value)>
                                        <span class="form-selectgroup-label d-flex align-items-start gap-3 p-3 h-100 text-start">
                                            <span class="form-selectgroup-check flex-shrink-0 mt-1"></span>
                                            <span>
                                                <span class="d-flex align-items-center gap-2 fw-semibold text-body"><x-icon :name="$option->value === 'local' ? 'server' : 'cloud'" :size="20" />{{ $option->label() }}</span>
                                                <span class="d-block text-secondary fw-normal mt-1">{{ __('platform.storage.driver_help.'.$option->value) }}</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('driver')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </fieldset>

                    <div x-show="driver === 's3'" x-cloak>
                        <fieldset class="mb-2">
                            <legend class="h4 mb-3">{{ __('platform.storage.connection') }}</legend>
                            <div class="row">
                                <div class="col-lg-6"><x-form.field name="endpoint" type="url" :label="__('platform.storage.fields.endpoint')" :value="$settings->endpoint" placeholder="https://" autocomplete="off" :help="__('platform.storage.endpoint_help')" /></div>
                                <div class="col-sm-6 col-lg-3"><x-form.field name="region" :label="__('platform.storage.fields.region')" :value="$settings->region" class="font-monospace" autocomplete="off" required :help="__('platform.storage.region_help')" /></div>
                                <div class="col-sm-6 col-lg-3 pt-lg-4"><x-form.switch name="path_style" :label="__('platform.storage.path_style')" :checked="$settings->path_style" :help="__('platform.storage.path_style_help')" /></div>
                            </div>
                        </fieldset>

                        <fieldset class="mb-2">
                            <legend class="h4 mb-3">{{ __('platform.storage.buckets') }}</legend>
                            <div class="row">
                                <div class="col-lg-6"><x-form.field name="bucket" :label="__('platform.storage.fields.bucket')" :value="$settings->bucket" class="font-monospace" autocomplete="off" required /></div>
                                <div class="col-lg-6"><x-form.field name="private_bucket" :label="__('platform.storage.fields.private_bucket')" :value="$settings->private_bucket" class="font-monospace" autocomplete="off" :help="__('platform.storage.private_bucket_help')" /></div>
                            </div>
                        </fieldset>

                        <fieldset class="mb-2">
                            <legend @class(['h4', 'mb-1' => $hasKeys, 'mb-3' => ! $hasKeys])>{{ __('platform.storage.keys') }}</legend>
                            @if ($hasKeys)
                                <p class="form-text mt-0 mb-3">{{ __('platform.storage.keys_saved') }}</p>
                            @endif
                            <div class="row">
                                <div class="col-lg-6"><x-form.field name="access_key" :label="__('platform.storage.fields.access_key')" class="font-monospace" autocomplete="off" spellcheck="false" :required="! $hasKeys" :placeholder="$hasKeys ? __('platform.storage.saved_placeholder') : null" /></div>
                                <div class="col-lg-6"><x-form.field name="secret_key" type="password" :label="__('platform.storage.fields.secret_key')" class="font-monospace" autocomplete="new-password" :required="! $hasKeys" :placeholder="$hasKeys ? __('platform.storage.saved_placeholder') : null" /></div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="h4 mb-3">{{ __('platform.storage.public') }}</legend>
                            <div class="row">
                                <div class="col-lg-6"><x-form.field name="public_url" type="url" :label="__('platform.storage.fields.public_url')" :value="$settings->public_url" placeholder="https://" autocomplete="off" required :help="__('platform.storage.public_url_help')" /></div>
                                <div class="col-lg-6 pt-lg-4"><x-form.switch name="public_acl" :label="__('platform.storage.public_acl')" :checked="$settings->public_acl" :help="__('platform.storage.public_acl_help')" /></div>
                            </div>
                        </fieldset>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <button type="submit" class="btn" formaction="{{ route('admin.settings.storage.test') }}" x-show="driver === 's3'" x-cloak>{{ __('platform.storage.test') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('platform.storage.save') }}</button>
                </div>
            </form>
        </div>

        <div class="col-12 col-xl-4 col-xxl-3">
            @if ($report)
                <x-check-report :report="$report" class="mb-3" id="storage-report" :title="__('platform.storage.report')" :passed="__('platform.storage.report_passed')" :failed="__('platform.storage.report_failed')" />
            @endif

            <section class="card" aria-labelledby="storage-files">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="storage-files">{{ __('platform.storage.files') }}</h2>
                        <p class="card-subtitle text-secondary mb-0">{{ __('platform.storage.files_text') }}</p>
                    </div>
                </div>
                @if ($counts === [])
                    <div class="card-body text-secondary">{{ __('platform.storage.none') }}</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($counts as $disk => $files)
                            <li class="list-group-item d-flex justify-content-between gap-2">
                                <span>{{ __('platform.storage.disks.'.$disk) }}</span>
                                <span class="nf-num fw-medium">{{ number_format($files, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($pending > 0)
                    <div class="card-body border-top">
                        <p class="mb-2">{{ trans_choice('platform.storage.pending', $pending) }}</p>
                        <p class="form-text mt-0">{{ __('platform.storage.move_help') }}</p>
                        <form method="POST" action="{{ route('admin.settings.storage.move') }}">
                            @csrf
                            <button type="submit" class="btn w-100">{{ __('platform.storage.move') }}</button>
                        </form>
                        <p class="form-text mb-0">{{ __('platform.storage.move_command', ['command' => 'php artisan media:move --to='.$driver->value]) }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
