@php($heading = $prompt->exists ? $prompt->name : __('membership.admin.new_prompt'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.prompts') => route('admin.membership.prompts.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ $prompt->exists ? route('admin.membership.prompts.update', $prompt) : route('admin.membership.prompts.store') }}" novalidate>
        @csrf @if ($prompt->exists) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-7">
                <section class="card">
                    <div class="card-body">
                        <x-form.field name="name" :label="__('membership.admin.prompt_name')" :value="$prompt->name" :help="__('membership.admin.prompt_name_help')" required maxlength="120" />
                        <x-form.field name="kind" type="select" :label="__('membership.admin.prompt_kind')">
                            @foreach (\App\Modules\Membership\Models\Prompt::KINDS as $kind)<option value="{{ $kind }}" @selected(old('kind', $prompt->kind) === $kind)>{{ __('membership.admin.prompt_kinds.'.$kind) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="headline" :label="__('membership.admin.prompt_headline')" :value="$prompt->headline" required maxlength="160" />
                        <x-form.field name="text" type="textarea" rows="3" :label="__('membership.admin.prompt_text')" :value="$prompt->text" maxlength="500" />
                        <x-form.field name="button" :label="__('membership.admin.prompt_button')" :value="$prompt->button" required maxlength="60" />
                        <x-form.field name="newsletter_list_id" type="select" :label="__('membership.admin.prompt_list')" :help="__('membership.admin.prompt_list_help')">
                            <option value="">—</option>
                            @foreach ($lists as $list)<option value="{{ $list->id }}" @selected((int) old('newsletter_list_id', $prompt->newsletter_list_id) === $list->id)>{{ $list->name }} ({{ strtoupper($list->locale) }})</option>@endforeach
                        </x-form.field>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="locale" type="select" :label="__('newsletters.admin.edition')">
                            @foreach ($editions as $edition)<option value="{{ $edition }}" @selected(old('locale', $prompt->locale) === $edition)>{{ strtoupper($edition) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="audience" type="select" :label="__('membership.admin.prompt_audience')">
                            @foreach (\App\Modules\Membership\Models\Prompt::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', $prompt->audience) === $audience)>{{ __('membership.admin.prompt_audiences.'.$audience) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="category_ids[]" id="f-category_ids" type="select" :label="__('newsletters.admin.sections')" :help="__('newsletters.admin.sections_help')" multiple size="6">
                            @foreach ($categories as ['term' => $term, 'depth' => $depth])<option value="{{ $term->id }}" @selected(in_array($term->id, $prompt->category_ids ?? [], true))>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>@endforeach
                        </x-form.field>
                        <div class="row">
                            <div class="col-6"><x-form.field name="every_days" type="number" min="0" max="90" :label="__('membership.admin.prompt_every')" :value="$prompt->every_days" :help="__('membership.admin.prompt_every_help')" /></div>
                            <div class="col-6"><x-form.field name="priority" type="number" min="-100" max="100" :label="__('membership.admin.prompt_priority')" :value="$prompt->priority ?? 0" /></div>
                        </div>
                        <div class="row">
                            <div class="col-6"><x-form.field name="starts_at" type="datetime-local" :label="__('membership.admin.prompt_from')" :value="$prompt->starts_at?->format('Y-m-d\TH:i')" /></div>
                            <div class="col-6"><x-form.field name="ends_at" type="datetime-local" :label="__('membership.admin.prompt_until')" :value="$prompt->ends_at?->format('Y-m-d\TH:i')" /></div>
                        </div>
                        <x-form.switch name="is_active" :label="__('membership.admin.prompt_active')" :checked="old('is_active', $prompt->is_active)" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('membership.admin.save') }}</button></div>
            </div>
        </div>
    </form>
    @if ($prompt->exists)
        <form method="POST" action="{{ route('admin.membership.prompts.destroy', $prompt) }}" class="mt-3" data-confirm="{{ __('membership.admin.prompt_delete_confirm') }}" data-confirm-button="{{ __('membership.admin.prompt_delete') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-ghost-danger">{{ __('membership.admin.prompt_delete') }}</button></form>
    @endif
</x-layouts.admin>
