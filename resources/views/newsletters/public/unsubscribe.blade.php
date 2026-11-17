<x-layouts.public :title="__('newsletters.public.unsubscribe_title')" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ $done ? __('newsletters.public.unsubscribed_title') : __('newsletters.public.unsubscribe_title') }}</h1>
        @if ($done)
            <p class="nf-auth__intro" role="status">{{ __('newsletters.public.unsubscribed_text', ['email' => $subscription->email, 'list' => $subscription->list->name]) }}</p>
        @else
            <p class="nf-auth__intro">{{ __('newsletters.public.unsubscribe_text', ['email' => $subscription->email, 'list' => $subscription->list->name]) }}</p>
            <form method="POST" action="{{ $action }}">
                <button type="submit" class="nf-button nf-button--primary">{{ __('newsletters.public.unsubscribe') }}</button>
            </form>
        @endif
    </div>
</x-layouts.public>
