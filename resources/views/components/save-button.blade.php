@if ($signedIn)
    <form method="POST" action="{{ $action }}" class="nf-action">
        @csrf
        <input type="hidden" name="article_id" value="{{ $articleId }}">
        <input type="hidden" name="saved" value="{{ $saved ? 0 : 1 }}">
        <button type="submit" @class(['nf-action__button', 'is-on' => $saved]) aria-pressed="{{ $saved ? 'true' : 'false' }}"><x-icon name="bookmark" :size="18" />{{ $saved ? __('audience.lists.saved_button') : __('audience.lists.save') }}</button>
    </form>
@else
    <a class="nf-action__button" href="{{ $signIn }}" rel="nofollow"><x-icon name="bookmark" :size="18" />{{ __('audience.lists.save') }}<span class="visually-hidden"> · {{ __('audience.lists.sign_in_to_save') }}</span></a>
@endif
