@if ($signedIn)
    <form method="POST" action="{{ $action }}" class="nf-action">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="id" value="{{ $id }}">
        <input type="hidden" name="following" value="{{ $following ? 0 : 1 }}">
        <button type="submit" @class(['nf-action__button', 'is-on' => $following]) aria-pressed="{{ $following ? 'true' : 'false' }}" aria-label="{{ $following ? __('audience.lists.stop_label', ['name' => $name]) : __('audience.lists.follow_label', ['name' => $name]) }}">
            <x-icon :name="$following ? 'check' : 'plus'" :size="18" />{{ $following ? __('audience.lists.following') : __('audience.lists.follow') }}
        </button>
    </form>
@else
    <a class="nf-action__button" href="{{ $signIn }}" rel="nofollow" aria-label="{{ __('audience.lists.follow_label', ['name' => $name]) }}"><x-icon name="plus" :size="18" />{{ __('audience.lists.follow') }}</a>
@endif
