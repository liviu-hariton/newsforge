{{-- "Listen to this story": shown only when the audio reads the story as it is now and the reader may read it in full. --}}
@if ($audio)
    <div class="nf-listen">
        <p class="nf-listen__title" id="listen-title"><x-icon name="headphones" :size="18" /> {{ __('content.listen.title') }} <span class="nf-label nf-label--ai">{{ __('content.listen.ai_voice') }}</span></p>
        <audio class="nf-listen__player" controls preload="none" src="{{ $audio }}" aria-labelledby="listen-title"></audio>
    </div>
@endif
