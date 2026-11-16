@php($editing = $task->exists)
<x-layouts.admin :title="$editing ? $task->label() : __('platform.scheduler.create')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.scheduler.title') => route('admin.settings.scheduler.index'), $editing ? $task->label() : __('platform.scheduler.create')]" />
    </x-slot:breadcrumbs>

    <div class="row row-cards">
        <div @class(['col-12', 'col-lg-8 col-xxl-9' => $editing])>
            <form method="POST" action="{{ $editing ? route('admin.settings.scheduler.update', $task) : route('admin.settings.scheduler.store') }}" class="card" novalidate>
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="card-body">
                    <p class="text-secondary">{{ __('platform.scheduler.custom_text') }}</p>
                    <div class="row">
                    <div class="col-md-6 col-xl-4"><x-form.field name="name" :label="__('platform.scheduler.name')" :value="$task->name" required /></div>
                    @if ($shellAllowed)
                        <div class="col-md-6 col-xl-2"><x-form.field name="type" type="select" :label="__('platform.scheduler.type')">
                            <option value="artisan" @selected(old('type', $task->type) === 'artisan')>{{ __('platform.scheduler.type_artisan') }}</option>
                            <option value="shell" @selected(old('type', $task->type) === 'shell')>{{ __('platform.scheduler.type_shell') }}</option>
                        </x-form.field></div>
                    @else
                        <input type="hidden" name="type" value="artisan">
                    @endif
                    <div class="col-12 col-xl"><x-form.field name="command" :label="__('platform.scheduler.command')" :value="$task->command" :help="__('platform.scheduler.command_help')" class="font-monospace" required /></div>
                    </div>
                    @include('platform.scheduler.partials.schedule-fields')
                    <div class="row"><div class="col-md-6 col-lg-3"><x-form.field name="timeout_seconds" type="number" :label="__('platform.scheduler.timeout')" :value="$task->timeout_seconds" :suffix="__('platform.scheduler.seconds')" min="10" max="3600" class="nf-num" required /></div></div>
                    <x-form.switch name="is_enabled" :label="__('platform.scheduler.enabled')" :checked="$task->is_enabled" />
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.settings.scheduler.index') }}" class="btn btn-ghost-secondary">{{ __('platform.confirm.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('platform.scheduler.save') }}</button>
                </div>
            </form>
            @if ($editing)
                <div class="mt-3">
                    <x-delete-button :action="route('admin.settings.scheduler.destroy', $task)" :name="$task->label()"
                        :question="__('platform.scheduler.confirm_delete', ['task' => $task->label()])"
                        :confirm="__('platform.scheduler.delete')" />
                </div>
            @endif
        </div>
        @if ($editing)
            <div class="col-12 col-lg-4 col-xxl-3">
                @include('platform.scheduler.partials.side', ['task' => $task, 'recent' => $task->runs()->limit(5)->get()])
            </div>
        @endif
    </div>
</x-layouts.admin>
