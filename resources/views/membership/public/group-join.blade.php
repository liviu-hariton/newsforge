<x-layouts.public :title="__('membership.groups.join.title')" robots="noindex, nofollow">
    <div class="nf-container nf-listing">
        <div class="nf-tips__form">
            <h1 class="nf-listing__title">{{ __('membership.groups.join.title') }}</h1>
            @if ($result === \App\Modules\Membership\Actions\JoinGroup::JOINED || $result === \App\Modules\Membership\Actions\JoinGroup::ALREADY)
                <div class="nf-tips__sent" role="status">
                    <h2>{{ __('membership.groups.join.joined_title') }}</h2>
                    <p>{{ __('membership.groups.join.joined_text') }} <a href="{{ url('/') }}">{{ __('membership.groups.join.home') }}</a></p>
                </div>
            @elseif ($result === \App\Modules\Membership\Actions\JoinGroup::FULL)
                <p class="nf-notice nf-notice--warn" role="alert">{{ __('membership.groups.join.full') }}</p>
            @elseif (! $invite || $result === \App\Modules\Membership\Actions\JoinGroup::INVALID)
                <p class="nf-notice nf-notice--warn" role="alert">{{ __('membership.groups.join.invalid') }}</p>
            @elseif (! $reader)
                <p class="nf-listing__intro">{{ __('membership.groups.join.intro', ['group' => $invite->group->name]) }}</p>
                <p>{{ __('membership.groups.join.sign_in_first', ['email' => $invite->email]) }}</p>
                <p class="nf-join__actions">
                    <a class="nf-button nf-button--primary" href="{{ $login }}">{{ __('membership.groups.join.sign_in') }}</a>
                    <a class="nf-button nf-button--outline" href="{{ $register }}">{{ __('membership.groups.join.register') }}</a>
                </p>
            @else
                <p class="nf-listing__intro">{{ __('membership.groups.join.intro', ['group' => $invite->group->name]) }}</p>
                <form method="POST" action="{{ url()->current() }}">
                    @csrf
                    <p>{{ __('membership.groups.join.as', ['name' => $reader->name, 'email' => $reader->email]) }}</p>
                    <button type="submit" class="nf-button nf-button--primary">{{ __('membership.groups.join.take') }}</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.public>
