{{-- The AI translation of this draft: what to check before publishing, or why it stopped. data-nf-reload makes the
     waiting page open the editor when it sees this. --}}
@if ($aiTranslation && $aiTranslation->reviewed_at === null)
    @if ($aiTranslation->status === \App\Modules\Content\Models\ArticleTranslation::DONE)
        <div class="alert alert-warning" id="ai-translation" data-nf-reload role="note">
            <x-icon name="nf-ai" class="me-1" />
            {{ __('content.translate_ai.done', ['model' => $aiTranslation->model]) }}
            @if ($aiTranslation->missing > 0) {{ trans_choice('content.translate_ai.missing', $aiTranslation->missing, ['count' => $aiTranslation->missing]) }}@endif
            @if ($aiSource)<a href="{{ route('admin.content.articles.edit', $aiSource) }}" target="_blank" rel="noopener">{{ __('content.translate_ai.original', ['edition' => strtoupper($aiSource->locale)]) }}</a>@endif
        </div>
        @foreach (\App\Modules\Content\Actions\TranslateArticle::FIELDS as $field)
            <input type="hidden" form="article-form" name="ai_assist[{{ $field }}]" value="{{ $aiTranslation->token }}">
        @endforeach
    @elseif ($aiTranslation->status === \App\Modules\Content\Models\ArticleTranslation::FAILED)
        <div class="alert alert-danger" id="ai-translation" data-nf-reload role="alert">
            @php($reason = (string) $aiTranslation->reason)
            {{ __('content.translate_ai.failed', ['reason' => trans()->has('content.translate_ai.reasons.'.$reason) ? __('content.translate_ai.reasons.'.$reason) : (trans()->has('ai.unavailable.'.$reason) ? __('ai.unavailable.'.$reason) : __('content.translate_ai.reasons.unexpected'))]) }}
        </div>
    @endif
@endif
