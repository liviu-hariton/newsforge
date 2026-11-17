@php
    $editing = $contact->exists;
    $heading = $editing ? $contact->name : __('contacts.new');
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('contacts.title') => route('admin.contacts.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.contacts.update', $contact) : route('admin.contacts.store') }}" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="name" :label="__('contacts.fields.name')" :value="$contact->name" required maxlength="200" autofocus />
                        <div class="row">
                            <div class="col-md-6"><x-form.field name="organisation" :label="__('contacts.fields.organisation')" :value="$contact->organisation" maxlength="200" /></div>
                            <div class="col-md-6"><x-form.field name="role" :label="__('contacts.fields.role')" :value="$contact->role" maxlength="200" /></div>
                        </div>
                        <x-form.field name="notes" type="textarea" rows="4" :label="__('contacts.fields.notes')" :value="$contact->notes" :help="__('contacts.notes_help')" />
                    </div>
                </section>
                <section class="card mb-3" aria-labelledby="details-title">
                    <div class="card-header"><div><h2 class="card-title" id="details-title">{{ __('contacts.details') }}</h2><p class="card-subtitle mb-0">{{ __('contacts.details_help') }}</p></div></div>
                    <div class="card-body">
                        <div class="row">
                            {{-- Never filled in: seeing the details goes through "Show phone and e-mail", which is logged. --}}
                            <div class="col-md-6"><x-form.field name="email" type="email" :label="__('contacts.fields.email')" autocomplete="off" :placeholder="$editing && $contact->getRawOriginal('email') ? __('contacts.kept') : null" /></div>
                            <div class="col-md-6"><x-form.field name="phone" :label="__('contacts.fields.phone')" autocomplete="off" :placeholder="$editing && $contact->getRawOriginal('phone') ? __('contacts.kept') : null" /></div>
                        </div>
                        <x-form.field name="other" :label="__('contacts.fields.other')" :help="__('contacts.other_help')" autocomplete="off" :placeholder="$editing && $contact->getRawOriginal('other') ? __('contacts.kept') : null" />
                        @if ($editing && $contact->hasDetails())
                            <label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="clear_details" value="1"><span class="form-check-label">{{ __('contacts.clear_details') }}</span></label>
                        @endif
                        <x-form.switch name="is_sensitive" :label="__('contacts.fields.sensitive')" :checked="old('is_sensitive', $contact->is_sensitive)" :help="__('contacts.sensitive_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-4">
                <section class="card mb-3" aria-labelledby="links-title">
                    <div class="card-header"><div><h2 class="card-title" id="links-title">{{ __('contacts.about') }}</h2><p class="card-subtitle mb-0">{{ __('contacts.about_help') }}</p></div></div>
                    <div class="card-body">
                        <x-form.field name="category_ids[]" id="f-category_ids" type="select" :label="__('contacts.sections')" multiple size="6">
                            @foreach ($categories as ['term' => $term, 'depth' => $depth])<option value="{{ $term->id }}" @selected(in_array($term->id, $linked['category'] ?? [], true))>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="tag_ids[]" id="f-tag_ids" type="select" :label="__('contacts.tags')" multiple size="6">
                            @foreach ($tags as $term)<option value="{{ $term->id }}" @selected(in_array($term->id, $linked['tag'] ?? [], true))>{{ $term->name }}</option>@endforeach
                        </x-form.field>
                        @if ($topics !== [])
                            <x-form.field name="topic_ids[]" id="f-topic_ids" type="select" :label="__('contacts.topics')" multiple size="4">
                                @foreach ($topics as $term)<option value="{{ $term->id }}" @selected(in_array($term->id, $linked['topic'] ?? [], true))>{{ $term->name }}</option>@endforeach
                            </x-form.field>
                        @endif
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('contacts.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
