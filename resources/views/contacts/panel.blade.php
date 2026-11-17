<section class="nf-panel__group" aria-labelledby="contacts-panel-title">
    <h3 class="h5" id="contacts-panel-title">{{ __('contacts.panel.title') }}</h3>
    @forelse ($linked as $contact)
        <div class="d-flex justify-content-between align-items-start gap-2 small mb-1">
            <a href="{{ route('admin.contacts.show', $contact) }}">{{ $contact->name }}</a>
            @if ($canLink)<button type="submit" form="contact-unlink-{{ $contact->id }}" class="btn btn-link btn-sm p-0 text-secondary">{{ __('contacts.panel.unlink') }}</button>@endif
        </div>
    @empty
        <p class="small text-secondary mb-2">{{ __('contacts.panel.none') }}</p>
    @endforelse
    @if ($related->isNotEmpty())
        <p class="small fw-semibold mt-2 mb-1">{{ __('contacts.panel.related') }}</p>
        @foreach ($related as $contact)
            <div class="d-flex justify-content-between align-items-start gap-2 small mb-1">
                <span><a href="{{ route('admin.contacts.show', $contact) }}">{{ $contact->name }}</a>@if ($contact->role || $contact->organisation)<span class="text-secondary"> · {{ collect([$contact->role, $contact->organisation])->filter()->join(', ') }}</span>@endif</span>
                @if ($canLink)<button type="submit" form="contact-link" name="contact_id" value="{{ $contact->id }}" class="btn btn-link btn-sm p-0">{{ __('contacts.panel.link') }}</button>@endif
            </div>
        @endforeach
    @endif
    @if ($canLink && $all->isNotEmpty())
        <div class="input-group input-group-sm mt-2">
            <label class="visually-hidden" for="contact-pick">{{ __('contacts.panel.pick') }}</label>
            <select id="contact-pick" name="contact_id" form="contact-link" class="form-select">
                @foreach ($all as $contact)<option value="{{ $contact->id }}">{{ $contact->name }}@if ($contact->organisation) · {{ $contact->organisation }}@endif</option>@endforeach
            </select>
            <button type="submit" form="contact-link" class="btn">{{ __('contacts.panel.link') }}</button>
        </div>
    @endif
</section>
