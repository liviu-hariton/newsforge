<x-layouts.public :title="$newsroom" robots="noindex, follow" :chrome="false">
    <div class="nf-holding">
        <header class="nf-holding__masthead">
            <p class="nf-holding__newsroom">{{ $newsroom }}</p>
        </header>

        <main class="nf-holding__main" id="content">
            <h1 class="nf-holding__title">{{ __('fronts.holding.title') }}</h1>
            <p class="nf-holding__text nf-end-mark">{{ __('fronts.holding.text') }}</p>
        </main>

        <footer class="nf-holding__footer">
            <p><a href="https://newsforge.eu/">{{ __('fronts.holding.published_with') }}</a></p>
        </footer>
    </div>
</x-layouts.public>
