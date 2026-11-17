<x-layouts.admin :title="__('platform.alerts.title')">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button type="submit" class="btn">{{ __('platform.alerts.mark_all') }}</button></form>
        <a href="{{ route('admin.notifications.settings') }}" class="btn"><x-icon name="adjustments" class="me-1" />{{ __('platform.alerts.settings') }}</a>
    </x-slot:actions>
    <x-flash />
    <div class="card nf-alerts-page">
        <div class="list-group list-group-flush">
            @include('platform.notifications.items', ['notifications' => $notifications])
        </div>
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
</x-layouts.admin>
