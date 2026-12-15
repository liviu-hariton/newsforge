{{-- "Get alerts": hidden until the script finds a browser that can take them; nothing is asked before the press. --}}
@if ($push)
    <div class="nf-push" data-nf-push hidden
        data-key="{{ $push['key'] }}" data-subscribe="{{ $push['subscribe'] }}" data-unsubscribe="{{ $push['unsubscribe'] }}" data-worker="{{ $push['worker'] }}" data-locale="{{ $locale }}"
        data-on="{{ __('push.public.on') }}" data-off="{{ __('push.public.off') }}" data-denied="{{ __('push.public.denied') }}" data-done="{{ $reader ? __('push.public.done_reader') : __('push.public.done') }}" data-stopped="{{ __('push.public.stopped') }}">
        <button type="button" class="nf-push__toggle" data-nf-push-toggle aria-pressed="false">{{ __('push.public.on') }}</button>
        <p class="nf-push__status" data-nf-push-status role="status" aria-live="polite"></p>
    </div>
@endif
