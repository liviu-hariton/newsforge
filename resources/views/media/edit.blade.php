@php($heading = $item->title ?: __('media.edit'))
@php($original = route('admin.media.preview', [$item, 'original']))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('media.menu') => route('admin.media.index'), $heading]" />
    </x-slot:breadcrumbs>
    <x-slot:subtitle>
        @if ($item->width){{ __('media.dimensions', ['width' => $item->width, 'height' => $item->height]) }} · @endif
        {{ __('media.uploaded_by', ['name' => $item->uploader?->name ?? '—', 'date' => $item->created_at?->translatedFormat('j M Y, H:i')]) }}
    </x-slot:subtitle>

    <x-flash />
    @error('media')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <form method="POST" action="{{ route('admin.media.update', $item) }}" novalidate
          x-data="{ x: {{ old('focal_x', $item->focal_x) }}, y: {{ old('focal_y', $item->focal_y) }}, pick(e) { const r = e.currentTarget.getBoundingClientRect(); this.x = Math.round((e.clientX - r.left) / r.width * 1000) / 1000; this.y = Math.round((e.clientY - r.top) / r.height * 1000) / 1000; } }">
        @csrf
        @method('PUT')
        <input type="hidden" name="focal_x" :value="x" value="{{ $item->focal_x }}">
        <input type="hidden" name="focal_y" :value="y" value="{{ $item->focal_y }}">

        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card" aria-labelledby="media-focal">
                    <div class="card-header"><h2 class="card-title" id="media-focal">{{ __('media.focal') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary small">{{ __('media.focal_help') }}</p>
                        <button type="button" class="nf-focal" x-on:click="pick($event)" aria-describedby="media-focal">
                            <img src="{{ $original }}" alt="" @if ($item->width) width="{{ $item->width }}" height="{{ $item->height }}" @endif>
                            <span class="nf-focal__marker" x-bind:style="`left: ${x * 100}%; top: ${y * 100}%`" aria-hidden="true"></span>
                        </button>
                        <h3 class="h4 mt-4">{{ __('media.crops') }}</h3>
                        <div class="nf-crops">
                            @foreach (__('media.ratios') as $ratio => $label)
                                <figure class="nf-crops__item">
                                    <div class="nf-crops__frame nf-crops__frame--{{ $ratio }}" style="background-image: url('{{ $original }}')" x-bind:style="`background-image: url('{{ $original }}'); background-position: ${x * 100}% ${y * 100}%`"></div>
                                    <figcaption>{{ $label }}</figcaption>
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card mt-3" aria-labelledby="media-uses">
                    <div class="card-header"><h2 class="card-title" id="media-uses">{{ __('media.uses') }}</h2></div>
                    <div class="card-body">
                        @forelse ($uses as $use)
                            <div>@if ($use['url'])<a href="{{ $use['url'] }}">{{ $use['label'] }}</a>@else{{ $use['label'] }}@endif</div>
                        @empty
                            <p class="text-secondary mb-0">{{ __('media.unused') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-12 col-lg-5">
                <section class="card" aria-labelledby="media-details">
                    <div class="card-header"><h2 class="card-title" id="media-details">{{ __('media.details') }}</h2></div>
                    <div class="card-body">
                        @if ($item->is_private)<x-alert tone="warning">{{ __('media.private_help') }}</x-alert>@endif
                        @if ($altAi && $item->file()?->type === 'image')
                            @include('media.alt-ai')
                        @endif
                        <x-form.translated name="alt" :label="__('media.alt')" :values="$item->getTranslations('alt')" maxlength="300" :help="__('media.alt_help')" />
                        <x-form.translated name="caption" type="textarea" rows="3" :label="__('media.caption')" :values="$item->getTranslations('caption')" />
                        <x-form.field name="credit" :label="__('media.credit')" :value="$item->credit" :help="__('media.credit_help')" />
                        <x-form.field name="copyright" :label="__('media.copyright')" :value="$item->copyright" />
                        <x-form.field name="source" :label="__('media.source')" :value="$item->source" />
                        <x-form.field name="licence_expires_on" type="date" :label="__('media.licence_expires_on')" :value="$item->licence_expires_on?->toDateString()" :help="__('media.licence_help')" />
                        <x-form.field name="title" :label="__('media.title_field')" :value="$item->title" />
                        <x-form.switch name="is_ai_generated" :label="__('media.ai_generated')" :checked="$item->is_ai_generated" :help="__('media.ai_help')" />
                        @if ($aiAssists !== [])
                            <h3 class="h5 mt-3"><x-icon name="nf-ai" class="me-1" />{{ __('media.alt_ai.assisted') }}</h3>
                            <ul class="list-unstyled small text-secondary mb-0">
                                @foreach ($aiAssists as $assist)
                                    <li>{{ __('content.ai.assisted_line', ['field' => __('media.alt_ai.fields.alt', ['locale' => strtoupper(substr($assist->field, 4))]), 'feature' => $assist->featureLabel, 'model' => $assist->model, 'name' => $assist->reviewerName ?? __('content.ai.nobody'), 'date' => $assist->at->timezone(config('app.timezone'))->translatedFormat('j M Y, H:i')]) }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                @if ($item->iptc)
                    <section class="card mt-3" aria-labelledby="media-iptc">
                        <div class="card-header"><h2 class="card-title" id="media-iptc">{{ __('media.iptc') }}</h2></div>
                        <div class="card-body">
                            <dl class="row mb-0 small">
                                @foreach ($item->iptc as $field => $value)
                                    <dt class="col-4 fw-normal text-secondary">{{ $field }}</dt>
                                    <dd class="col-8">{{ is_array($value) ? implode(', ', $value) : $value }}</dd>
                                @endforeach
                            </dl>
                        </div>
                    </section>
                @endif
                @if ($item->credentials)
                    @php($credentials = $item->credentials)
                    <section class="card mt-3" aria-labelledby="media-credentials">
                        <div class="card-header"><h2 class="card-title" id="media-credentials">{{ __('media.credentials.title') }}</h2></div>
                        <div class="card-body">
                            <p class="small text-secondary">{{ __('media.credentials.intro') }}</p>
                            <dl class="row mb-0 small">
                                @if ($credentials['signer'] ?? null)
                                    <dt class="col-4 fw-normal text-secondary">{{ __('media.credentials.signer') }}</dt>
                                    <dd class="col-8">{{ $credentials['signer'] }}</dd>
                                @endif
                                @if ($credentials['generator'] ?? null)
                                    <dt class="col-4 fw-normal text-secondary">{{ __('media.credentials.generator') }}</dt>
                                    <dd class="col-8">{{ $credentials['generator'] }}</dd>
                                @endif
                                @if (($credentials['actions'] ?? []) !== [])
                                    <dt class="col-4 fw-normal text-secondary">{{ __('media.credentials.actions') }}</dt>
                                    <dd class="col-8">{{ implode(', ', array_map(static fn (string $action): string => \Illuminate\Support\Facades\Lang::has($key = 'media.credentials.action_names.'.str_replace('.', '_', substr($action, 5))) ? __($key) : $action, $credentials['actions'])) }}</dd>
                                @endif
                                @if ($credentials['ai'] ?? false)
                                    <dt class="col-4 fw-normal text-secondary">{{ __('media.credentials.ai') }}</dt>
                                    <dd class="col-8">{{ __('media.credentials.ai_yes') }}</dd>
                                @endif
                            </dl>
                            <p class="small text-secondary mt-3 mb-1">{{ __('media.credentials.check') }}</p>
                            <p class="small mb-0"><a href="{{ $original }}" download>{{ __('media.credentials.download') }}</a> · <a href="https://contentcredentials.org/verify" target="_blank" rel="noopener">{{ __('media.credentials.verify') }}</a></p>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <div class="d-flex justify-content-between gap-2 mt-3">
            <a href="{{ route('admin.media.index') }}" class="btn btn-ghost-secondary">{{ __('media.back') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('media.save') }}</button>
        </div>
    </form>

    <div class="mt-4 text-end">
        <x-delete-button :action="route('admin.media.destroy', $item)" :name="$heading" :question="__('media.confirm_delete', ['name' => $heading])" :confirm="__('media.delete')" />
    </div>
</x-layouts.admin>
