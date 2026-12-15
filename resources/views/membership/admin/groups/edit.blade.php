@php($tz = config('app.timezone'))
<x-layouts.admin :title="$group->name">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), __('membership.groups.title') => route('admin.membership.groups.index'), $group->name]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $group->seats === null ? trans_choice('membership.groups.seats_open', count($members), ['used' => count($members)]) : __('membership.groups.seats_used', ['used' => count($members), 'seats' => $group->seats]) }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <section class="card mb-3" aria-labelledby="invite-title">
                <div class="card-header"><h2 class="card-title" id="invite-title">{{ __('membership.groups.invite') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.membership.groups.invite', $group) }}" novalidate>
                        @csrf
                        <x-form.field name="emails" id="invite-emails" type="textarea" rows="3" bag="invite" class="font-monospace" :label="__('membership.groups.emails')" :help="__('membership.groups.emails_help', ['days' => \App\Modules\Membership\Models\GroupInvite::DAYS])" />
                        @php($editions = app(\App\Modules\Platform\Contracts\Editions::class))
                        @if (count($editions->enabled()) > 1)
                            <x-form.field name="locale" id="invite-locale" type="select" bag="invite" :label="__('membership.groups.language')">
                                @foreach ($editions->enabled() as $locale)<option value="{{ $locale }}" @selected($locale === $editions->default())>{{ strtoupper($locale) }}</option>@endforeach
                            </x-form.field>
                        @else
                            <input type="hidden" name="locale" value="{{ $editions->default() }}">
                        @endif
                        <button type="submit" class="btn btn-primary"><x-icon name="mail" class="me-1" />{{ __('membership.groups.send') }}</button>
                    </form>
                </div>
                @if ($invites->isNotEmpty())
                    <div class="card-header border-top"><h3 class="card-title h4">{{ __('membership.groups.pending') }}</h3></div>
                    <div class="list-group list-group-flush">
                        @foreach ($invites as $invite)
                            <div class="list-group-item d-flex align-items-center gap-3">
                                <span class="me-auto">{{ $invite->email }} <span class="text-secondary small">· {{ $invite->isOpen() ? __('membership.groups.expires', ['date' => $invite->expires_at->timezone($tz)->translatedFormat('j M')]) : __('membership.groups.expired') }}</span></span>
                                <form method="POST" action="{{ route('admin.membership.groups.invites.destroy', [$group, $invite]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary">{{ __('membership.groups.revoke') }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card mb-3" aria-labelledby="members-title">
                <div class="card-header"><h2 class="card-title" id="members-title">{{ __('membership.groups.members') }}</h2></div>
                @if ($members === [])
                    <div class="card-body"><x-empty-state icon="users">{{ __('membership.groups.no_members') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($members as $row)
                            <div class="list-group-item d-flex align-items-center gap-3">
                                <span class="me-auto">
                                    <span class="d-block">{{ $row['reader']?->name ?? __('membership.groups.reader_gone') }} @if ($row['reader'])<span class="text-secondary">· {{ $row['reader']->email }}</span>@endif</span>
                                    <span class="d-block text-secondary small nf-num">{{ __('membership.groups.via.'.$row['member']->via) }} · {{ $row['member']->created_at->timezone($tz)->translatedFormat('j M Y') }}</span>
                                </span>
                                <form method="POST" action="{{ route('admin.membership.groups.members.destroy', [$group, $row['member']]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary text-nowrap">{{ __('membership.groups.free_seat') }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card mb-3" aria-labelledby="group-fields">
                <div class="card-header"><h2 class="card-title" id="group-fields">{{ __('membership.groups.details') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.membership.groups.update', $group) }}" novalidate>
                        @csrf
                        @method('PUT')
                        @include('membership.admin.groups.fields', ['prefix' => 'edit'])
                        <button type="submit" class="btn btn-primary">{{ __('membership.groups.save') }}</button>
                    </form>
                </div>
                <div class="card-footer d-flex align-items-center gap-2 text-secondary">
                    <x-delete-button :action="route('admin.membership.groups.destroy', $group)" :name="$group->name" :question="__('membership.groups.delete_confirm')" :confirm="__('membership.groups.delete')" />
                    {{ __('membership.groups.delete') }}
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
