<x-layouts.admin :title="__('comments.admin.settings')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('comments.admin.title') => route('admin.comments.index'), __('comments.admin.settings')]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ route('admin.comments.settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-xl-6">
                <section class="card">
                    <div class="card-body">
                        <x-form.switch name="enabled" :label="__('comments.settings.enabled')" :checked="$settings->enabled" />
                        <x-form.field name="who" type="select" :label="__('comments.settings.who')">
                            @foreach (['readers', 'members'] as $who)<option value="{{ $who }}" @selected($settings->who === $who)>{{ __('comments.settings.whos.'.$who) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="premoderation" type="select" :label="__('comments.settings.premoderation')">
                            @foreach (['none', 'new_readers', 'all'] as $mode)<option value="{{ $mode }}" @selected($settings->premoderation === $mode)>{{ __('comments.settings.modes.'.$mode) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="new_reader_comments" type="number" min="0" max="50" :label="__('comments.settings.new_reader_comments')" :value="$settings->new_reader_comments" />
                        <div class="row">
                            <div class="col-6"><x-form.field name="offender_rate" type="number" min="0" max="100" :label="__('comments.settings.offender_rate')" :value="$settings->offender_rate" :help="__('comments.settings.offender_help')" /></div>
                            <div class="col-6"><x-form.field name="offender_minimum" type="number" min="1" max="100" :label="__('comments.settings.offender_minimum')" :value="$settings->offender_minimum" /></div>
                        </div>
                        <div class="row">
                            <div class="col-6"><x-form.field name="edit_minutes" type="number" min="0" max="1440" :label="__('comments.settings.edit_minutes')" :value="$settings->edit_minutes" /></div>
                            <div class="col-6"><x-form.field name="max_length" type="number" min="200" max="10000" :label="__('comments.settings.max_length')" :value="$settings->max_length" /></div>
                        </div>
                        <x-form.field name="notice" :label="__('comments.settings.notice')" :value="$settings->notice" :help="__('comments.settings.notice_help')" maxlength="300" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="banned_words" type="textarea" rows="6" :label="__('comments.settings.banned_words')" :value="$settings->banned_words" :help="__('comments.settings.banned_help')" />
                        <x-form.field name="suspect_words" type="textarea" rows="6" :label="__('comments.settings.suspect_words')" :value="$settings->suspect_words" :help="__('comments.settings.suspect_help')" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('comments.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
