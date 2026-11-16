{{-- The five cron fields and the clock they are read on. --}}
@php($fields = $task->cronFields())
<fieldset class="mb-3" aria-describedby="schedule-help">
    <legend class="form-label">{{ __('platform.scheduler.schedule') }}</legend>
    <div class="row g-2">
        @foreach (['minute', 'hour', 'day', 'month', 'weekday'] as $field)
            <div class="col">
                <x-form.field :name="$field" :label="__('platform.scheduler.fields.'.$field)" :value="$fields[$field]" class="font-monospace" required />
            </div>
        @endforeach
    </div>
    <div class="form-text" id="schedule-help">
        {{ __('platform.scheduler.now_reads') }} <strong>{{ \App\Modules\Platform\Scheduler\CronDescriber::describe($task->cron_expression) }}</strong>.
        {{ __('platform.scheduler.cron_hint') }}
    </div>
</fieldset>
<div class="row"><div class="col-lg-6">
<x-form.field name="timezone" type="select" :label="__('platform.scheduler.timezone')">
    <option value="">{{ __('platform.scheduler.newsroom_clock', ['zone' => config('app.timezone')]) }}</option>
    @foreach (timezone_identifiers_list() as $zone)
        <option value="{{ $zone }}" @selected(old('timezone', $task->timezone) === $zone)>{{ $zone }}</option>
    @endforeach
</x-form.field>
</div></div>
