@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('newsletters.admin.subscribers_of', ['list' => $list->name])">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('newsletters.admin.lists') => route('admin.newsletters.lists.index'), $list->name => route('admin.newsletters.lists.edit', $list), __('newsletters.admin.subscribers')]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="{{ route('admin.newsletters.subscribers.export', $list) }}" class="btn"><x-icon name="download" class="me-1" />{{ __('newsletters.admin.export') }}</a></x-slot:actions>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <form method="GET" class="d-flex flex-wrap gap-2 mb-3" role="search">
                <label class="visually-hidden" for="sub-q">{{ __('newsletters.admin.search') }}</label>
                <input id="sub-q" type="search" name="q" value="{{ $search }}" class="form-control" style="max-width: 20rem" placeholder="{{ __('newsletters.admin.search_placeholder') }}">
                <label class="visually-hidden" for="sub-status">{{ __('newsletters.admin.state') }}</label>
                <select id="sub-status" name="status" class="form-select" style="max-width: 14rem">
                    <option value="">{{ __('newsletters.admin.all') }}</option>
                    @foreach (\App\Modules\Newsletters\Data\SubscriptionStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case->value)>{{ __('newsletters.admin.statuses.'.$case->value) }}</option>@endforeach
                </select>
                <button type="submit" class="btn">{{ __('newsletters.admin.search') }}</button>
            </form>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>{{ __('newsletters.public.email') }}</th><th>{{ __('newsletters.admin.state') }}</th><th>{{ __('newsletters.admin.source') }}</th><th>{{ __('newsletters.admin.since') }}</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($subscriptions as $subscription)
                                <tr>
                                    <td>{{ $subscription->email }}</td>
                                    <td>{{ __('newsletters.admin.statuses.'.$subscription->status->value) }}</td>
                                    <td>{{ __('newsletters.admin.sources.'.$subscription->source) }}</td>
                                    <td class="nf-num">{{ ($subscription->confirmed_at ?? $subscription->consented_at)->timezone($tz)->translatedFormat('j M Y') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.newsletters.subscribers.destroy', [$list, $subscription]) }}" data-confirm="{{ __('newsletters.admin.remove_confirm') }}" data-confirm-button="{{ __('newsletters.admin.remove') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-link btn-sm p-0 text-secondary">{{ __('newsletters.admin.remove') }}</button></form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">{{ __('newsletters.admin.no_subscribers') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-3">{{ $subscriptions->links() }}</div>
        </div>
        <div class="col-12 col-xl-4">
            <form method="POST" action="{{ route('admin.newsletters.subscribers.invite', $list) }}" class="card" novalidate>
                @csrf
                <div class="card-body">
                    <h2 class="card-title">{{ __('newsletters.admin.invite') }}</h2>
                    <x-form.field name="emails" type="textarea" rows="4" :label="__('newsletters.admin.invite_label')" :help="__('newsletters.admin.invite_help')" />
                    <button type="submit" class="btn">{{ __('newsletters.admin.invite_send') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
