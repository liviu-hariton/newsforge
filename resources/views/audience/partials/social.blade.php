@if ($providers !== [])
    <div class="nf-auth__or" aria-hidden="true"><span>{{ __('audience.or') }}</span></div>
    <ul class="nf-auth__providers">
        @foreach ($providers as $provider)
            <li><a class="nf-button nf-button--outline nf-button--block" href="{{ $pages->url('social', $locale, $provider->key) }}"><x-icon :name="'brand-'.$provider->key" :size="20" />{{ __('audience.continue_with', ['provider' => $provider->name]) }}</a></li>
        @endforeach
    </ul>
@endif
