{{-- "Suggest alt text" on the media page (Settings → AI › Alt text): a proposal per edition, used on a click. --}}
<section class="nf-ai-suggest mb-3" aria-labelledby="alt-ai-title" x-data="nfAiAid({ url: @js(route('admin.media.alt', $item)), failed: @js(__('content.ai.failed')) })">
    <div class="d-flex align-items-center justify-content-between gap-2">
        <h3 class="h5 mb-0" id="alt-ai-title"><x-icon name="nf-ai" class="me-1" />{{ __('media.alt_ai.title') }}</h3>
        <button type="button" class="btn btn-sm" x-on:click="ask()" :disabled="busy" :aria-busy="busy ? 'true' : 'false'">
            <span x-show="!busy" x-text="proposals ? @js(__('content.ai.again')) : @js(__('media.alt_ai.ask'))">{{ __('media.alt_ai.ask') }}</span>
            <span x-show="busy" x-cloak>{{ __('media.alt_ai.looking') }}</span>
        </button>
    </div>
    <p class="form-text mb-0">{{ __('media.alt_ai.help') }}</p>
    <p class="text-danger small mt-2 mb-0" x-show="error" x-text="error" role="alert" x-cloak></p>
    <p class="text-secondary small mt-2 mb-0" x-show="demo" x-cloak>{{ __('media.alt_ai.demo') }}</p>
    <div aria-live="polite">
        <template x-if="proposals">
            <ul class="nf-ai-suggest__list">
                @foreach ($locales as $locale)
                    <li class="nf-ai-suggest__item" x-show="proposals['{{ $locale }}']">
                        <span class="nf-ai-suggest__text">@if (count($locales) > 1)<strong>{{ strtoupper($locale) }}</strong> @endif<span x-text="proposals['{{ $locale }}']"></span></span>
                        <button type="button" class="btn btn-sm" x-on:click="use('alt-{{ $locale }}-', proposals['{{ $locale }}'])" :class="{ 'btn-primary': chosen['alt-{{ $locale }}-'] }"
                                x-text="chosen['alt-{{ $locale }}-'] ? @js(__('content.ai.used')) : @js(__('content.ai.use'))"></button>
                    </li>
                @endforeach
            </ul>
        </template>
    </div>
    @foreach ($locales as $locale)
        <input type="hidden" name="ai_assist[alt_{{ $locale }}]" :value="tokens['alt-{{ $locale }}-'] ?? ''" :disabled="!tokens['alt-{{ $locale }}-']">
    @endforeach
</section>
