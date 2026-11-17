@php($tz = config('app.timezone'))
@forelse ($notifications as $notification)
    @php($type = App\Modules\Platform\Data\AlertType::tryFrom($notification->data['type'] ?? ''))
    <a href="{{ route('admin.notifications.open', $notification->id) }}" @class(['dropdown-item nf-alert', 'is-unread' => $notification->read_at === null])>
        <x-icon :name="$type?->icon() ?? 'bell'" :size="18" class="flex-shrink-0 mt-1" />
        <span class="nf-alert__text">
            <span class="nf-alert__type">{{ $type?->label() }}</span>
            <span class="nf-alert__title">{{ $notification->data['title'] ?? '' }}</span>
            @if ($notification->data['body'] ?? null)<span class="nf-alert__body">{{ \Illuminate\Support\Str::limit($notification->data['body'], 120) }}</span>@endif
            <span class="nf-alert__meta">@if ($notification->data['by'] ?? null){{ $notification->data['by'] }} · @endif{{ $notification->created_at?->locale(app()->getLocale())->diffForHumans() }}</span>
        </span>
    </a>
@empty
    <div class="dropdown-item-text text-secondary small">{{ __('platform.alerts.none') }}</div>
@endforelse
