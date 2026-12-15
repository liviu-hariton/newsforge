{{-- The editor's AI tab: one section per aid switched on (Settings → AI). Proposals fill a field only on a click. --}}
<p class="form-text mt-0">{{ __('content.aids.intro') }}</p>
@foreach ($aids as $aid)
    <section class="nf-ai-suggest" aria-labelledby="aid-{{ $aid }}-title" x-data="nfAiAid({ url: @js(route('admin.content.articles.aids', [$article, $aid])), failed: @js(__('content.ai.failed')) })">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <h3 class="h5 mb-0" id="aid-{{ $aid }}-title"><x-icon name="nf-ai" class="me-1" />{{ __('content.aids.'.$aid.'.title') }}</h3>
            <button type="button" class="btn btn-sm" x-on:click="ask()" :disabled="busy" :aria-busy="busy ? 'true' : 'false'">
                <span x-show="!busy" x-text="proposals ? @js(__('content.ai.again')) : @js(__('content.aids.'.$aid.'.ask'))">{{ __('content.aids.'.$aid.'.ask') }}</span>
                <span x-show="busy" x-cloak>{{ __('content.ai.suggesting') }}</span>
            </button>
        </div>
        <p class="form-text mb-0">{{ __('content.aids.'.$aid.'.help') }}</p>
        <p class="text-danger small mt-2 mb-0" x-show="error" x-text="error" role="alert" x-cloak></p>
        <p class="text-secondary small mt-2 mb-0" x-show="demo" x-cloak>{{ __('content.ai.demo') }}</p>
        <div aria-live="polite">
            <template x-if="proposals">
                <div>
                    @if ($aid === 'headlines')
                        <ul class="nf-ai-suggest__list">
                            <template x-for="text in (proposals.headline ?? [])" :key="text">
                                <li class="nf-ai-suggest__item">
                                    <span class="nf-ai-suggest__text" x-text="text"></span>
                                    <button type="button" class="btn btn-sm" x-on:click="use('headline', text)" :class="{ 'btn-primary': chosen.headline === text }" :aria-pressed="chosen.headline === text ? 'true' : 'false'"
                                            x-text="chosen.headline === text ? @js(__('content.ai.used')) : @js(__('content.ai.use'))"></button>
                                </li>
                            </template>
                        </ul>
                        <input type="hidden" name="ai_assist[headline]" :value="tokens.headline ?? ''" :disabled="!tokens.headline">
                    @elseif ($aid === 'key_points')
                        <ul class="nf-ai-suggest__points">
                            <template x-for="text in (proposals.key_points ?? [])" :key="text"><li x-text="text"></li></template>
                        </ul>
                        <button type="button" class="btn btn-sm" x-on:click="useAll('key_points', proposals.key_points ?? [])" :class="{ 'btn-primary': chosen.key_points }" :aria-pressed="chosen.key_points ? 'true' : 'false'"
                                x-text="chosen.key_points ? @js(__('content.ai.used')) : @js(__('content.aids.key_points.use'))"></button>
                        <input type="hidden" name="ai_assist[key_points]" :value="tokens.key_points ?? ''" :disabled="!tokens.key_points">
                    @elseif ($aid === 'tags')
                        <div class="nf-ai-suggest__tags">
                            <template x-for="tag in (proposals.tags ?? [])" :key="tag">
                                <button type="button" class="btn btn-sm" x-on:click="addTag(tag)" :class="{ 'btn-primary': chosen[tag] }" :aria-pressed="chosen[tag] ? 'true' : 'false'">
                                    <x-icon name="plus" class="me-1" /><span x-text="tag"></span>
                                </button>
                            </template>
                        </div>
                    @elseif ($aid === 'copy_edit')
                        <p class="small text-secondary mt-2 mb-0" x-show="(proposals.issues ?? []).length === 0">{{ __('content.aids.copy_edit.none') }}</p>
                        <ol class="nf-ai-suggest__issues">
                            <template x-for="(issue, index) in (proposals.issues ?? [])" :key="index">
                                <li>
                                    <del x-text="issue.quote"></del>
                                    <ins x-text="issue.suggestion"></ins>
                                    <span class="text-secondary small d-block" x-text="issue.reason"></span>
                                </li>
                            </template>
                        </ol>
                    @endif
                </div>
            </template>
        </div>
    </section>
@endforeach
