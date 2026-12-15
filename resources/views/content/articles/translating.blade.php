{{-- A draft AI is translating: the editor opens once the translation is in (the region below reloads the page). --}}
<x-layouts.admin :title="$article->headline">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.articles.title') => route('admin.content.articles.index'), $article->headline]" /></x-slot:breadcrumbs>
    <x-flash />
    <div class="card">
        <div class="card-body">
            <div id="ai-translation" data-nf-refresh role="status" aria-live="polite">
                <h2 class="h3 d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm text-secondary" aria-hidden="true"></span>{{ __('content.translate_ai.working_title', ['edition' => strtoupper($article->locale)]) }}</h2>
                <p class="text-secondary mb-0">{{ __('content.translate_ai.working') }}</p>
            </div>
        </div>
    </div>
</x-layouts.admin>
