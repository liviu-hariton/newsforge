@php($tz = config('app.timezone'))
<x-layouts.admin :title="$reader->email">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('audience.admin.title') => route('admin.readers.index'), $reader->email]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $reader->name }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <section class="card mb-3" aria-labelledby="reader-account">
                <div class="card-header"><h2 class="card-title" id="reader-account">{{ __('audience.admin.account') }}</h2></div>
                <div class="card-body">
                    <dl class="nf-facts mb-0">
                        <dt>{{ __('audience.admin.state') }}</dt>
                        <dd>@if ($reader->banned_at){{ __('audience.admin.closed_since', ['date' => $reader->banned_at->timezone($tz)->translatedFormat('j M Y')]) }}@elseif ($reader->email_verified_at){{ __('audience.admin.confirmed') }}@else{{ __('audience.admin.unverified') }}@endif</dd>
                        <dt>{{ __('audience.admin.joined') }}</dt><dd class="nf-num">{{ $reader->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</dd>
                        <dt>{{ __('audience.admin.last_sign_in') }}</dt><dd class="nf-num">{{ $reader->last_login_at?->timezone($tz)->translatedFormat('j M Y, H:i') ?? '—' }}</dd>
                        <dt>{{ __('audience.admin.sign_in_ways') }}</dt><dd>{{ collect([$reader->password !== null ? __('audience.fields.password') : null, __('audience.admin.email_link'), ...array_map(static fn (string $p): string => \App\Modules\Audience\SignIn\SocialSignIn::PROVIDERS[$p] ?? $p, $identities)])->filter()->join(', ') }}</dd>
                        <dt>{{ __('audience.nav.saved') }}</dt><dd class="nf-num">{{ $saved }}</dd>
                        <dt>{{ __('audience.nav.following') }}</dt><dd class="nf-num">{{ $follows }}</dd>
                        <dt>{{ __('audience.nav.history') }}</dt><dd>{{ $reader->history_enabled ? __('audience.admin.on') : __('audience.admin.off') }}</dd>
                    </dl>
                    <p class="small text-secondary mt-3 mb-0">{{ __('audience.admin.privacy_note') }}</p>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            @can('readers.manage')
                <section class="card mb-3" aria-labelledby="reader-groups">
                    <div class="card-header"><h2 class="card-title" id="reader-groups">{{ __('audience.admin.groups') }}</h2></div>
                    <div class="card-body">
                        @if ($groups->isEmpty())
                            <p class="text-secondary mb-0">{{ __('audience.admin.no_groups') }} <a href="{{ route('admin.readers.groups.create') }}">{{ __('audience.admin.new_group') }}</a></p>
                        @else
                            <form method="POST" action="{{ route('admin.readers.groups', $reader) }}">
                                @csrf @method('PUT')
                                @foreach ($groups as $group)
                                    @php($byDomain = in_array($group->id, $memberOf, true) && ! in_array($group->id, $manual, true))
                                    <label class="form-check">
                                        <input type="checkbox" class="form-check-input" name="groups[]" value="{{ $group->id }}" @checked(in_array($group->id, $manual, true))>
                                        <span class="form-check-label">{{ $group->name }}@if ($byDomain) <span class="text-secondary small">· {{ __('audience.admin.by_domain', ['domain' => $group->email_domain]) }}</span>@endif</span>
                                    </label>
                                @endforeach
                                <button type="submit" class="btn mt-2">{{ __('audience.preferences.save') }}</button>
                            </form>
                        @endif
                    </div>
                </section>
                <section class="card" aria-labelledby="reader-actions">
                    <div class="card-header"><h2 class="card-title" id="reader-actions">{{ __('audience.admin.actions') }}</h2></div>
                    <div class="card-body d-grid gap-2">
                        <form method="POST" action="{{ route('admin.readers.status', $reader) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="close" value="{{ $reader->banned_at ? 0 : 1 }}">
                            <button type="submit" class="btn w-100">{{ $reader->banned_at ? __('audience.admin.reopen') : __('audience.admin.close') }}</button>
                        </form>
                        <p class="small text-secondary mb-1">{{ __('audience.admin.close_help') }}</p>
                        <form method="POST" action="{{ route('admin.readers.destroy', $reader) }}" data-confirm="{{ __('audience.admin.erase_confirm') }}" data-confirm-button="{{ __('audience.admin.erase') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-ghost-danger w-100">{{ __('audience.admin.erase') }}</button>
                        </form>
                    </div>
                </section>
            @endcan
        </div>
    </div>
</x-layouts.admin>
