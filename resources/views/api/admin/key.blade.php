<x-layouts.admin :title="__('api.admin.keys.new')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('api.admin.title') => route('admin.api.index'), __('api.admin.keys.new')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('api.admin.keys.create_intro') }}</x-slot:subtitle>

    <form method="POST" action="{{ route('admin.api.keys.store') }}" class="card" style="max-width: 52rem" novalidate>
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-7">
                    <x-form.field name="name" :label="__('api.admin.keys.name')" :help="__('api.admin.keys.name_help')" required maxlength="100" autocomplete="off" />
                </div>
                <div class="col-12 col-md-5">
                    <x-form.field name="expires" type="select" :label="__('api.admin.keys.expires')" required>
                        @foreach (['never', '30', '90', '365'] as $option)
                            <option value="{{ $option }}" @selected(old('expires', '365') === $option)>{{ __('api.admin.keys.expires_in.'.$option) }}</option>
                        @endforeach
                    </x-form.field>
                </div>
            </div>

            <fieldset @class(['mt-2', 'is-invalid' => $errors->has('scopes') || $errors->has('scopes.*')]) aria-describedby="scopes-error">
                <legend class="form-label required">{{ __('api.admin.keys.what') }}<span class="visually-hidden"> ({{ __('platform.required') }})</span></legend>
                @if ($errors->has('scopes') || $errors->has('scopes.*'))
                    <div class="invalid-feedback d-block mb-2" id="scopes-error">{{ $errors->first('scopes') ?: $errors->first('scopes.*') }}</div>
                @endif
                <div class="table-responsive">
                    <table class="table table-vcenter mb-0">
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">{{ __('api.admin.reference') }}</span></th>
                                <th scope="col" class="text-center w-1">{{ __('api.admin.keys.read') }}</th>
                                <th scope="col" class="text-center w-1">{{ __('api.admin.keys.write') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($groups as $resource => $scopes)
                                <tr>
                                    <th scope="row" class="fw-normal" id="scope-{{ $resource }}">
                                        <span class="fw-medium">{{ __('api.resources.'.$resource.'.title') }}</span>
                                        @if (in_array($resource.':full_text', $scopes, true))
                                            <label class="form-check mt-2 mb-0">
                                                <input type="checkbox" class="form-check-input" name="scopes[]" value="{{ $resource }}:full_text" aria-describedby="full-text-help" @checked(in_array($resource.':full_text', (array) old('scopes', []), true))>
                                                <span class="form-check-label">{{ __('api.admin.keys.full_text') }}</span>
                                                <span class="form-check-description" id="full-text-help">{{ __('api.admin.keys.full_text_help') }}</span>
                                            </label>
                                        @endif
                                    </th>
                                    @foreach (['read', 'write'] as $kind)
                                        <td class="text-center">
                                            @if (in_array($resource.':'.$kind, $scopes, true))
                                                <input type="checkbox" class="form-check-input m-0" name="scopes[]" value="{{ $resource }}:{{ $kind }}"
                                                    aria-label="{{ __('api.admin.keys.'.$kind) }}: {{ __('api.resources.'.$resource.'.title') }}"
                                                    @checked(in_array($resource.':'.$kind, (array) old('scopes', []), true))>
                                            @else
                                                <span class="text-secondary" aria-hidden="true">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </fieldset>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('admin.api.index') }}" class="btn btn-link">{{ __('platform.confirm.cancel') }}</a>
            <button type="submit" class="btn btn-primary"><x-icon name="key" class="me-1" />{{ __('api.admin.keys.create') }}</button>
        </div>
    </form>
</x-layouts.admin>
