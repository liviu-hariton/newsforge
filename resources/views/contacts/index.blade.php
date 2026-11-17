<x-layouts.admin :title="__('contacts.title')">
    <x-slot:subtitle>{{ __('contacts.intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.contacts.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('contacts.new') }}</a></x-slot:actions>
    <x-flash />
    <form method="GET" class="mb-3" role="search" style="max-width: 28rem">
        <label class="visually-hidden" for="contacts-q">{{ __('contacts.search') }}</label>
        <div class="input-group">
            <input id="contacts-q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('contacts.search_placeholder') }}">
            <button type="submit" class="btn">{{ __('contacts.search') }}</button>
        </div>
    </form>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('contacts.fields.name') }}</th><th>{{ __('contacts.fields.organisation') }}</th><th>{{ __('contacts.fields.role') }}</th><th class="text-end">{{ __('contacts.links') }}</th></tr></thead>
                <tbody>
                    @forelse ($contacts as $contact)
                        <tr>
                            <td><a href="{{ route('admin.contacts.show', $contact) }}" class="fw-medium">{{ $contact->name }}</a>@if ($contact->is_sensitive) <span class="badge bg-warning-lt ms-1">{{ __('contacts.sensitive_badge') }}</span>@endif</td>
                            <td>{{ $contact->organisation }}</td>
                            <td>{{ $contact->role }}</td>
                            <td class="text-end nf-num">{{ $contact->links_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-secondary">{{ $search !== '' ? __('contacts.no_results') : __('contacts.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $contacts->links() }}</div>
</x-layouts.admin>
