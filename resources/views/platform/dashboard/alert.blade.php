{{-- Something that needs someone now: a full-width line with the way to act. --}}
@php($icon = ['danger' => 'alert-triangle', 'warning' => 'clock', 'info' => 'info-circle'][$alert->tone] ?? 'info-circle')
<div class="nf-dash-alert nf-dash-alert--{{ $alert->tone }}" @if ($alert->tone === 'danger') role="alert" @else role="status" @endif>
    <x-icon :name="$icon" :size="18" class="nf-dash-alert__icon flex-shrink-0" />
    <div class="nf-dash-alert__text">
        <strong>{{ $alert->title }}</strong>
        @if ($alert->text)<span class="text-secondary">{{ $alert->text }}</span>@endif
    </div>
    @if ($alert->url)
        <a href="{{ $alert->url }}" class="nf-dash-alert__action">{{ $alert->action ?? __('platform.dashboard.open') }}</a>
    @endif
</div>
