<x-layouts.admin :title="__('platform.alerts.settings')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.alerts.title') => route('admin.notifications.index'), __('platform.alerts.settings')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('platform.alerts.settings_intro') }}</x-slot:subtitle>
    <x-flash />
    <form method="POST" action="{{ route('admin.notifications.save') }}" class="card" style="max-width: 48rem">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('platform.alerts.type') }}</th><th class="text-center">{{ __('platform.alerts.in_app') }}</th><th class="text-center">{{ __('platform.alerts.mail') }}</th><th class="text-center">{{ __('platform.alerts.browser') }}</th></tr></thead>
                <tbody>
                    @foreach ($types as $type)
                        <tr>
                            <th scope="row" class="fw-normal"><x-icon :name="$type->icon()" :size="16" class="me-2" />{{ $type->label() }}</th>
                            <td class="text-center"><x-icon name="check" :size="16" class="text-success" /><span class="visually-hidden">{{ __('platform.alerts.always') }}</span></td>
                            <td class="text-center"><input type="checkbox" class="form-check-input" name="mail[{{ $type->value }}]" value="1" @checked($user->wantsAlert($type, 'mail')) aria-label="{{ __('platform.alerts.mail') }}: {{ $type->label() }}"></td>
                            <td class="text-center"><input type="checkbox" class="form-check-input" name="browser[{{ $type->value }}]" value="1" @checked($user->wantsAlert($type, 'browser')) aria-label="{{ __('platform.alerts.browser') }}: {{ $type->label() }}"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body small text-secondary" x-data="{ state: window.Notification?.permission ?? 'unsupported' }">
            <span x-show="state === 'default'">{{ __('platform.alerts.browser_ask') }} <button type="button" class="btn btn-sm ms-1" x-on:click="Notification.requestPermission().then((p) => state = p)">{{ __('platform.alerts.browser_allow') }}</button></span>
            <span x-show="state === 'granted'" x-cloak>{{ __('platform.alerts.browser_granted') }}</span>
            <span x-show="state === 'denied'" x-cloak>{{ __('platform.alerts.browser_denied') }}</span>
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('platform.alerts.save') }}</button></div>
    </form>
</x-layouts.admin>
