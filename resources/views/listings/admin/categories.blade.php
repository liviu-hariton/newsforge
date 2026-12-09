<x-layouts.admin :title="__('listings.admin.categories')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), __('listings.admin.categories')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('listings.admin.categories_intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        @foreach (\App\Modules\Listings\Models\Listing::TYPES as $type)
            <div class="col-12 col-xl-4">
                <section class="card" aria-labelledby="cat-{{ $type }}">
                    <div class="card-header"><h2 class="card-title" id="cat-{{ $type }}">{{ __('listings.admin.categories_of.'.$type) }}</h2></div>
                    <ul class="list-group list-group-flush">
                        @forelse ($categories->get($type, collect()) as $category)
                            <li class="list-group-item">
                                <details>
                                    <summary class="d-flex justify-content-between gap-2"><span>{{ $category->nameIn(app()->getLocale()) }} <span class="text-secondary small">/{{ $category->slug }}</span></span><span class="text-secondary small nf-num">{{ trans_choice('listings.admin.listing_count', $counts[$category->id] ?? 0, ['count' => $counts[$category->id] ?? 0]) }}</span></summary>
                                    <form method="POST" action="{{ route('admin.listings.categories.update', $category) }}" class="mt-3">
                                        @csrf @method('PUT')
                                        @foreach ($locales as $code)
                                            <x-form.field :name="'name['.$code.']'" :id="'c'.$category->id.'-name-'.$code" :label="__('listings.admin.name_in', ['locale' => strtoupper($code)])" :value="$category->getTranslation('name', $code, false)" maxlength="80" :required="$loop->first" />
                                        @endforeach
                                        <div class="row">
                                            <div class="col-7"><x-form.field name="slug" :id="'c'.$category->id.'-slug'" :label="__('listings.admin.slug')" :value="$category->slug" maxlength="80" /></div>
                                            <div class="col-5"><x-form.field name="position" type="number" :id="'c'.$category->id.'-position'" :label="__('listings.admin.position')" :value="$category->position" min="0" max="999" /></div>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">{{ __('listings.admin.save') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.listings.categories.destroy', $category) }}" class="mt-2" data-confirm="{{ __('listings.admin.delete_category_confirm') }}" data-confirm-button="{{ __('listings.admin.delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost-danger btn-sm">{{ __('listings.admin.delete') }}</button>
                                    </form>
                                </details>
                            </li>
                        @empty
                            <li class="list-group-item text-secondary">{{ __('listings.admin.no_categories') }}</li>
                        @endforelse
                    </ul>
                    <div class="card-footer">
                        <form method="POST" action="{{ route('admin.listings.categories.store') }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $type }}">
                            <x-form.field name="name[{{ $locales[0] }}]" :id="'new-'.$type" :label="__('listings.admin.new_category')" maxlength="80" required />
                            <button type="submit" class="btn btn-sm">{{ __('listings.admin.add_category') }}</button>
                        </form>
                    </div>
                </section>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
