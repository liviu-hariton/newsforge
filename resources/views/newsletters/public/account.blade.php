<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <p class="nf-account__lead">{{ __('newsletters.account.intro', ['email' => $reader->email]) }}</p>
    @if (! $reader->verified)
        <p class="nf-account__empty">{{ __('newsletters.account.confirm_first') }}</p>
    @elseif ($lists->isEmpty())
        <p class="nf-account__empty">{{ __('newsletters.public.none') }}</p>
    @else
        <form method="POST" action="{{ $action }}" class="nf-account__sections">
            @csrf @method('PUT')
            <div>
                @foreach ($lists as $list)
                    <label class="nf-switch">
                        <span>{{ $list->name }}@if ($list->cadence)<small>{{ $list->cadence }}</small>@endif @if (in_array($list->id, $pending, true))<small>{{ __('newsletters.account.pending') }}</small>@endif</span>
                        <input type="checkbox" role="switch" name="lists[]" value="{{ $list->id }}" @checked(in_array($list->id, $subscribed, true) || in_array($list->id, $pending, true))>
                    </label>
                @endforeach
            </div>
            <div><button type="submit" class="nf-button nf-button--outline">{{ __('audience.preferences.save') }}</button></div>
        </form>
    @endif
</x-audience.account>
