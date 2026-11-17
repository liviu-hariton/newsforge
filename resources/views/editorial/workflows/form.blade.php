@php($locales = app(App\Modules\Platform\Contracts\Editions::class)->enabled())
<x-layouts.admin :title="$workflow->getTranslation('name', app()->getLocale(), true)">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('editorial.desks.title') => route('admin.editorial.desks.index'), __('editorial.workflows.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('editorial.workflows.intro') }}</x-slot:subtitle>
    <x-flash />
    @error('stages')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <form method="POST" action="{{ route('admin.editorial.workflows.update', $workflow) }}" novalidate x-data="{ stages: @js(array_values($stages)) }">
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                <section class="card mb-3">
                    <div class="card-body"><x-form.translated name="name" :label="__('editorial.workflows.name')" :values="$workflow->getTranslations('name')" required /></div>
                </section>
                <section class="card mb-3" aria-labelledby="stages-title">
                    <div class="card-header"><div><h2 class="card-title" id="stages-title">{{ __('editorial.workflows.stages') }}</h2><p class="card-subtitle mb-0">{{ __('editorial.workflows.stages_help') }}</p></div></div>
                    <div class="card-body">
                        <template x-for="(stage, i) in stages" :key="stage.id ?? ('n' + i)">
                            <div class="nf-repeat-row">
                                <input type="hidden" :name="`stages[${i}][id]`" :value="stage.id ?? ''">
                                <div class="row g-2 align-items-start">
                                    <div class="col-auto pt-4"><span class="badge bg-secondary-lt nf-num" x-text="i + 1"></span></div>
                                    @foreach ($locales as $locale)
                                        <div class="col">
                                            <label class="form-label small" :for="`s-${i}-{{ $locale }}`">{{ __('editorial.workflows.stage_name') }} ({{ strtoupper($locale) }})</label>
                                            <input class="form-control" :id="`s-${i}-{{ $locale }}`" :name="`stages[${i}][name][{{ $locale }}]`" x-model="stage.name['{{ $locale }}']" maxlength="60" lang="{{ $locale }}">
                                        </div>
                                    @endforeach
                                    <div class="col-md-3">
                                        <label class="form-label small" :for="`s-${i}-kind`">{{ __('editorial.workflows.kind') }}</label>
                                        <select class="form-select" :id="`s-${i}-kind`" :name="`stages[${i}][kind]`" x-model="stage.kind">
                                            @foreach ($kinds as $kind)<option value="{{ $kind->value }}">{{ $kind->label() }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-9 offset-md-0">
                                        <label class="form-label small" :for="`s-${i}-roles`">{{ __('editorial.workflows.entry_roles') }}</label>
                                        <select class="form-select" :id="`s-${i}-roles`" :name="`stages[${i}][entry_role_ids][]`" multiple size="3" x-model="stage.entry_role_ids">
                                            @foreach ($roles as $role)<option value="{{ $role->id }}">{{ App\Enums\SystemRole::tryFrom($role->name)?->label() ?? $role->name }}</option>@endforeach
                                        </select>
                                        <div class="form-text">{{ __('editorial.workflows.entry_roles_help') }}</div>
                                    </div>
                                    <div class="col-12 col-md-3 align-self-end d-flex gap-1">
                                        <button type="button" class="btn btn-icon" :disabled="i === 0" @click="[stages[i - 1], stages[i]] = [stages[i], stages[i - 1]]" aria-label="{{ __('editorial.workflows.up') }}"><x-icon name="arrow-up" :size="18" /></button>
                                        <button type="button" class="btn btn-icon" :disabled="i === stages.length - 1" @click="[stages[i + 1], stages[i]] = [stages[i], stages[i + 1]]" aria-label="{{ __('editorial.workflows.down') }}"><x-icon name="arrow-down" :size="18" /></button>
                                        <button type="button" class="btn btn-icon btn-ghost-danger" @click="stages.splice(i, 1)" aria-label="{{ __('editorial.desks.remove') }}"><x-icon name="trash" :size="18" /></button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="card-footer"><button type="button" class="btn" @click="stages.push({ id: null, name: {}, kind: 'editing', entry_role_ids: [] })"><x-icon name="plus" :size="18" class="me-1" />{{ __('editorial.workflows.add_stage') }}</button></div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card mb-3"><div class="card-body small">
                    <h2 class="card-title">{{ __('editorial.workflows.kinds_title') }}</h2>
                    <dl class="nf-facts mb-0">
                        @foreach ($kinds as $kind)<dt>{{ $kind->label() }}</dt><dd>{{ __('editorial.kinds_help.'.$kind->value) }}</dd>@endforeach
                    </dl>
                </div></section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('editorial.workflows.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
