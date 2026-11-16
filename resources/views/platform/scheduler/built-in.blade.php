<x-layouts.admin :title="$task->label()">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.scheduler.title') => route('admin.settings.scheduler.index'), $task->label()]" />
    </x-slot:breadcrumbs>

    <div class="row row-cards">
        <div class="col-12 col-lg-8">
            <form method="POST" action="{{ route('admin.settings.scheduler.built-in.update', $task->runName()) }}" class="card" novalidate>
                @csrf
                @method('PUT')
                <div class="card-body">
                    <p class="text-secondary">{{ $task->help() }}</p>
                    <p class="small mb-3"><span class="text-secondary">{{ __('platform.scheduler.command') }}:</span> <code>{{ $task->commandLine() }}</code></p>
                    @include('platform.scheduler.partials.schedule-fields')
                    <x-form.switch name="is_enabled" :label="__('platform.scheduler.enabled')" :checked="$task->is_enabled" />
                    <p class="text-secondary small mb-0">{{ __('platform.scheduler.default_is', ['schedule' => \App\Modules\Platform\Scheduler\CronDescriber::describe((string) $task->definition()?->cron), 'cron' => $task->definition()?->cron]) }}</p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.settings.scheduler.index') }}" class="btn btn-ghost-secondary">{{ __('platform.confirm.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('platform.scheduler.save') }}</button>
                </div>
            </form>
            @if ($task->isCustomised())
                <form method="POST" action="{{ route('admin.settings.scheduler.built-in.reset', $task->runName()) }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn">{{ __('platform.scheduler.reset') }}</button>
                </form>
            @endif
        </div>
        <div class="col-12 col-lg-4">
            @include('platform.scheduler.partials.side', ['task' => $task, 'recent' => $recent])
        </div>
    </div>
</x-layouts.admin>
