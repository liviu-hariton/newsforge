@php
    $editing = $desk->exists;
    $heading = $editing ? $desk->label() : __('editorial.desks.new');
    $checkRows = old('checks', $desk->exists ? $desk->checks->map(fn ($c) => ['id' => $c->id, 'label' => $c->getTranslations('label'), 'role_ids' => array_map('strval', $c->role_ids ?? [])])->values()->all() : []);
    $memberRows = old('members', $members);
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('editorial.desks.title') => route('admin.editorial.desks.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    @if ($errors->any())<x-alert tone="danger">{{ __('editorial.desks.invalid') }}</x-alert>@endif

    <form method="POST" action="{{ $editing ? route('admin.editorial.desks.update', $desk) : route('admin.editorial.desks.store') }}" novalidate
          x-data="{ members: @js(array_values($memberRows)), checks: @js(array_values($checkRows)), seq: 0 }">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.translated name="name" :label="__('editorial.desks.name')" :values="$desk->getTranslations('name')" required />
                        <x-form.translated name="description" :label="__('editorial.desks.description')" :values="$desk->getTranslations('description')" :help="__('editorial.desks.description_help')" />
                        <x-form.field name="workflow_id" type="select" :label="__('editorial.desks.workflow')">
                            @foreach ($workflows as $workflow)<option value="{{ $workflow->id }}" @selected((int) old('workflow_id', $desk->workflow_id) === $workflow->id)>{{ $workflow->getTranslation('name', app()->getLocale(), true) }}</option>@endforeach
                        </x-form.field>
                        <x-form.switch name="enforce_signoff" :label="__('editorial.desks.enforce')" :checked="old('enforce_signoff', $desk->enforce_signoff)" :help="__('editorial.desks.enforce_help')" />
                        <x-form.switch name="is_active" :label="__('editorial.desks.active')" :checked="old('is_active', $desk->is_active)" />
                    </div>
                </section>

                <section class="card mb-3" aria-labelledby="checks-title">
                    <div class="card-header"><div><h2 class="card-title" id="checks-title">{{ __('editorial.desks.checks_title') }}</h2><p class="card-subtitle mb-0">{{ __('editorial.desks.checks_help') }}</p></div></div>
                    <div class="card-body">
                        <p class="text-secondary mb-0" x-show="checks.length === 0">{{ __('editorial.desks.no_checks') }}</p>
                        <template x-for="(check, i) in checks" :key="check.id ?? ('n' + i)">
                            <div class="nf-repeat-row">
                                <input type="hidden" :name="`checks[${i}][id]`" :value="check.id ?? ''">
                                <div class="row g-2">
                                    @foreach (app(App\Modules\Platform\Contracts\Editions::class)->enabled() as $locale)
                                        <div class="col-md-6">
                                            <label class="form-label small" :for="`c-${i}-{{ $locale }}`">{{ __('editorial.desks.check_label') }} ({{ strtoupper($locale) }})</label>
                                            <input class="form-control" :id="`c-${i}-{{ $locale }}`" :name="`checks[${i}][label][{{ $locale }}]`" x-model="check.label['{{ $locale }}']" maxlength="160" lang="{{ $locale }}">
                                        </div>
                                    @endforeach
                                    <div class="col-md-10">
                                        <label class="form-label small" :for="`c-${i}-roles`">{{ __('editorial.desks.check_roles') }}</label>
                                        <select class="form-select" :id="`c-${i}-roles`" :name="`checks[${i}][role_ids][]`" multiple size="3" x-model="check.role_ids">
                                            @foreach ($roles as $role)<option value="{{ $role->id }}">{{ App\Enums\SystemRole::tryFrom($role->name)?->label() ?? $role->name }}</option>@endforeach
                                        </select>
                                        <div class="form-text">{{ __('editorial.desks.check_roles_help') }}</div>
                                    </div>
                                    <div class="col-md-2 align-self-end"><button type="button" class="btn btn-ghost-danger w-100" @click="checks.splice(i, 1)"><x-icon name="trash" :size="18" class="me-1" />{{ __('editorial.desks.remove') }}</button></div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="card-footer"><button type="button" class="btn" @click="checks.push({ id: null, label: {}, role_ids: [] })"><x-icon name="plus" :size="18" class="me-1" />{{ __('editorial.desks.add_check') }}</button></div>
                </section>
            </div>

            <div class="col-12 col-xl-4">
                <section class="card mb-3" aria-labelledby="members-title">
                    <div class="card-header"><div><h2 class="card-title" id="members-title">{{ __('editorial.desks.members_title') }}</h2><p class="card-subtitle mb-0">{{ __('editorial.desks.members_help') }}</p></div></div>
                    <div class="card-body">
                        <template x-for="(member, i) in members" :key="'m' + i + member.user_id">
                            <div class="nf-repeat-row d-flex gap-2 align-items-center">
                                <label class="visually-hidden" :for="`m-${i}`">{{ __('editorial.desks.member') }}</label>
                                <select class="form-select" :id="`m-${i}`" :name="`members[${i}][user_id]`" x-model="member.user_id">
                                    <option value="">—</option>
                                    @foreach ($users as $staff)<option value="{{ $staff->id }}">{{ $staff->name }}</option>@endforeach
                                </select>
                                <label class="form-check mb-0 text-nowrap"><input type="checkbox" class="form-check-input" :name="`members[${i}][is_editor]`" value="1" x-model="member.is_editor"><span class="form-check-label">{{ __('editorial.desks.editor') }}</span></label>
                                <button type="button" class="btn btn-icon btn-ghost-danger" @click="members.splice(i, 1)" aria-label="{{ __('editorial.desks.remove') }}"><x-icon name="x" :size="18" /></button>
                            </div>
                        </template>
                    </div>
                    <div class="card-footer"><button type="button" class="btn" @click="members.push({ user_id: '', is_editor: false })"><x-icon name="plus" :size="18" class="me-1" />{{ __('editorial.desks.add_member') }}</button></div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('editorial.desks.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
