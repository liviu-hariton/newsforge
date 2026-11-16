<section class="card" aria-labelledby="term-seo">
    <div class="card-header"><h2 class="card-title" id="term-seo">{{ __('taxonomy.seo.title') }}</h2></div>
    <div class="card-body">
        <x-form.translated name="seo_title" :label="__('taxonomy.seo.page_title')" :values="$term->getTranslations('seo_title')" maxlength="70" :help="__('taxonomy.seo.page_title_help')" />
        <x-form.translated name="seo_description" type="textarea" rows="3" :label="__('taxonomy.seo.description')" :values="$term->getTranslations('seo_description')" maxlength="170" :help="__('taxonomy.seo.description_help')" />
    </div>
</section>
