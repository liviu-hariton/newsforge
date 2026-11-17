@php($tz = config('app.timezone'))
<x-layouts.admin :title="$contact->name">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('contacts.title') => route('admin.contacts.index'), $contact->name]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ collect([$contact->role, $contact->organisation])->filter()->join(' · ') }}@if ($contact->is_sensitive) <span class="badge bg-warning-lt ms-1">{{ __('contacts.sensitive_badge') }}</span>@endif</x-slot:subtitle>
    <x-slot:actions>
        @if ($canEdit)<a href="{{ route('admin.contacts.edit', $contact) }}" class="btn">{{ __('contacts.edit') }}</a>@endif
        @can('contacts.manage')
            <a href="{{ route('admin.contacts.export', $contact) }}" class="btn">{{ __('contacts.export') }}</a>
            <form method="POST" action="{{ route('admin.contacts.destroy', $contact) }}" data-confirm="{{ __('contacts.delete_confirm') }}" data-confirm-button="{{ __('contacts.delete') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-ghost-danger">{{ __('contacts.delete') }}</button></form>
        @endcan
    </x-slot:actions>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card mb-3" aria-labelledby="contact-details">
                <div class="card-header"><h2 class="card-title" id="contact-details">{{ __('contacts.details') }}</h2></div>
                <div class="card-body">
                    @if (! $contact->hasDetails())
                        <p class="text-secondary mb-0">{{ __('contacts.no_details') }}</p>
                    @elseif ($revealed)
                        <dl class="nf-facts mb-0">
                            @if ($contact->email)<dt>{{ __('contacts.fields.email') }}</dt><dd><a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></dd>@endif
                            @if ($contact->phone)<dt>{{ __('contacts.fields.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phone) }}">{{ $contact->phone }}</a></dd>@endif
                            @if ($contact->other)<dt>{{ __('contacts.fields.other') }}</dt><dd>{{ $contact->other }}</dd>@endif
                        </dl>
                        <p class="small text-secondary mt-2 mb-0">{{ __('contacts.revealed_note') }}</p>
                    @else
                        <form method="POST" action="{{ route('admin.contacts.reveal', $contact) }}">@csrf<button type="submit" class="btn"><x-icon name="eye" class="me-1" />{{ __('contacts.reveal') }}</button></form>
                        <p class="small text-secondary mt-2 mb-0">{{ __('contacts.reveal_help') }}</p>
                    @endif
                </div>
            </section>
            @if ($contact->notes)
                <section class="card mb-3"><div class="card-body"><h2 class="card-title">{{ __('contacts.fields.notes') }}</h2><div style="white-space: pre-line">{{ $contact->notes }}</div></div></section>
            @endif
            <section class="card" aria-labelledby="contact-stories">
                <div class="card-header"><h2 class="card-title" id="contact-stories">{{ __('contacts.stories') }}</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($stories as $story)
                        <li class="list-group-item"><a href="{{ $story->editUrl }}">{{ $story->headline }}</a> <x-stage-badge :kind="$story->status->stageKind()">{{ $story->status->label() }}</x-stage-badge></li>
                    @empty
                        <li class="list-group-item text-secondary">{{ __('contacts.no_stories') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card mb-3">
                <div class="card-body">
                    <h2 class="card-title">{{ __('contacts.about') }}</h2>
                    @foreach (['category' => 'contacts.sections', 'tag' => 'contacts.tags', 'topic' => 'contacts.topics'] as $type => $label)
                        @if ($terms[$type] !== [])<p class="mb-1"><strong>{{ __($label) }}:</strong> {{ collect($terms[$type])->pluck('name')->join(', ') }}</p>@endif
                    @endforeach
                    <p class="small text-secondary mb-0">{{ __('contacts.added_by', ['name' => $contact->creator?->name ?? '—', 'date' => $contact->created_at->timezone($tz)->translatedFormat('j M Y')]) }}</p>
                </div>
            </section>
            <section class="card" aria-labelledby="contact-audit">
                <div class="card-header"><h2 class="card-title" id="contact-audit">{{ __('contacts.audit') }}</h2></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($audit as $entry)
                        <li class="list-group-item">{{ $entry->causer?->name ?? '—' }} · {{ __('contacts.audit_events.'.\Illuminate\Support\Str::slug($entry->description, '_')) }} · <span class="nf-num text-secondary">{{ $entry->created_at?->timezone($tz)->translatedFormat('j M, H:i') }}</span></li>
                    @empty
                        <li class="list-group-item text-secondary">{{ __('contacts.audit_empty') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts.admin>
