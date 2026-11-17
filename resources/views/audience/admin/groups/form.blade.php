@php($heading = $group->exists ? $group->name : __('audience.admin.new_group'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('audience.admin.title') => route('admin.readers.index'), __('audience.admin.groups') => route('admin.readers.groups.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    @if (session('missing'))
        <div class="alert alert-warning" role="alert">{{ __('audience.admin.missing') }} {{ implode(', ', session('missing')) }}</div>
    @endif
    <div class="row row-cards">
        <div class="col-12 col-xl-6">
            <form method="POST" action="{{ $group->exists ? route('admin.readers.groups.update', $group) : route('admin.readers.groups.store') }}" class="card" novalidate>
                @csrf @if ($group->exists) @method('PUT') @endif
                <div class="card-body">
                    <x-form.field name="name" :label="__('audience.admin.group_name')" :value="$group->name" required maxlength="120" />
                    <x-form.field name="description" type="textarea" rows="2" :label="__('audience.admin.group_description')" :value="$group->description" />
                    <x-form.field name="email_domain" :label="__('audience.admin.email_domain')" :value="$group->email_domain" :help="__('audience.admin.email_domain_help')" placeholder="liceul-tulcea.ro" />
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">{{ __('audience.preferences.save') }}</button>
                </div>
            </form>
            @if ($group->exists)
                <form method="POST" action="{{ route('admin.readers.groups.destroy', $group) }}" class="mt-2" data-confirm="{{ __('audience.admin.group_delete_confirm') }}" data-confirm-button="{{ __('audience.admin.group_delete') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-ghost-danger">{{ __('audience.admin.group_delete') }}</button>
                </form>
            @endif
        </div>
        @if ($group->exists)
            <div class="col-12 col-xl-6">
                <section class="card" aria-labelledby="group-members">
                    <div class="card-header"><h2 class="card-title" id="group-members">{{ __('audience.admin.members') }}</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.readers.groups.members.add', $group) }}" novalidate>
                            @csrf
                            <x-form.field name="emails" type="textarea" rows="3" :label="__('audience.admin.add_members')" :help="__('audience.admin.add_members_help')" />
                            <button type="submit" class="btn">{{ __('audience.admin.add') }}</button>
                        </form>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($members as $member)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <a href="{{ route('admin.readers.show', $member) }}">{{ $member->email }}</a>
                                <form method="POST" action="{{ route('admin.readers.groups.members.remove', [$group, $member]) }}">@csrf @method('DELETE')<button type="submit" class="btn btn-link btn-sm p-0 text-secondary">{{ __('audience.admin.remove') }}</button></form>
                            </li>
                        @empty
                            <li class="list-group-item text-secondary">{{ $group->email_domain ? __('audience.admin.domain_only', ['domain' => $group->email_domain]) : __('audience.admin.no_members') }}</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        @endif
    </div>
</x-layouts.admin>
