{{-- Social accounts (Social): where the story went, where it will go by itself, and Post now for the rest. --}}
<section class="nf-panel__group" aria-labelledby="social-panel-title">
    <h3 class="h5" id="social-panel-title">{{ __('social.panel.title') }}</h3>
    <ul class="list-unstyled small mb-2 nf-social-list">
        @foreach ($rows as $row)
            @php($post = $row['post'])
            <li class="nf-social-list__item">
                <span class="fw-medium">{{ $row['name'] }}</span>
                <span class="text-secondary">
                    @if ($post?->status === \App\Modules\Social\Models\SocialPost::POSTED)
                        {{ __('social.panel.posted', ['time' => $post->posted_at?->timezone(config('app.timezone'))->format('d.m H:i')]) }}@if ($post->remote_url) · <a href="{{ $post->remote_url }}" target="_blank" rel="noopener">{{ __('social.panel.view') }}</a>@endif
                    @elseif ($post?->status === \App\Modules\Social\Models\SocialPost::QUEUED)
                        {{ __('social.panel.sending') }}
                    @elseif ($post?->status === \App\Modules\Social\Models\SocialPost::REMOVED)
                        {{ __('social.panel.removed') }}
                    @elseif ($post?->status === \App\Modules\Social\Models\SocialPost::FAILED)
                        <span class="text-danger">{{ __('social.panel.failed') }}</span> <span class="nf-social-list__error">{{ $post->error }}</span>
                    @elseif (! $published)
                        {{ $row['auto'] ? __('social.panel.will_post') : __('social.panel.manual') }}
                    @endif
                </span>
                @if ($published && ($post === null || $post->status === \App\Modules\Social\Models\SocialPost::FAILED))
                    <button type="submit" form="social-post" name="network" value="{{ $row['key'] }}" class="btn btn-sm nf-social-list__action">{{ $post === null ? __('social.panel.post_now') : __('social.panel.try_again') }}</button>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($published)
        <label class="form-label small mb-1" for="social-text">{{ __('social.panel.text') }}</label>
        <textarea id="social-text" name="social_text" form="social-post" rows="2" maxlength="500" class="form-control form-control-sm" placeholder="{{ $headline }}" aria-describedby="social-text-help"></textarea>
        <p class="small text-secondary mt-1 mb-0" id="social-text-help">{{ __('social.panel.text_help') }}</p>
    @endif
</section>
