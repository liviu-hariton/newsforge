{{-- A group plan's fields, for the new-group form and the edit page. --}}
@php
    $domainLines = implode(PHP_EOL, $group?->email_domains ?? []);
    $rangeLines = implode(PHP_EOL, $group?->ip_ranges ?? []);
@endphp
<x-form.field name="name" id="{{ $prefix }}-name" :label="__('membership.groups.name')" :value="$group?->name" maxlength="160" required :help="__('membership.groups.name_help')" />
<div class="row g-2">
    <div class="col-sm-6"><x-form.field name="starts_on" id="{{ $prefix }}-starts" type="date" :label="__('membership.groups.starts_on')" :value="$group?->starts_on?->toDateString() ?? now()->toDateString()" required /></div>
    <div class="col-sm-6"><x-form.field name="ends_on" id="{{ $prefix }}-ends" type="date" :label="__('membership.groups.ends_on')" :value="$group?->ends_on?->toDateString()" :help="__('membership.groups.ends_on_help')" /></div>
</div>
<x-form.field name="seats" id="{{ $prefix }}-seats" type="number" min="1" :label="__('membership.groups.seats')" :value="$group?->seats" :help="__('membership.groups.seats_help')" />
<x-form.field name="email_domains" id="{{ $prefix }}-domains" type="textarea" rows="2" class="font-monospace" :label="__('membership.groups.domains')" :value="$domainLines" :help="__('membership.groups.domains_help')" />
<x-form.field name="ip_ranges" id="{{ $prefix }}-ranges" type="textarea" rows="2" class="font-monospace" :label="__('membership.groups.ranges')" :value="$rangeLines" :help="__('membership.groups.ranges_help')" />
@if ($group)
    <div class="row g-2">
        <div class="col-sm-6"><x-form.field name="contact_name" id="{{ $prefix }}-contact" :label="__('membership.groups.contact_name')" :value="$group->contact_name" maxlength="120" /></div>
        <div class="col-sm-6"><x-form.field name="contact_email" id="{{ $prefix }}-contact-email" type="email" :label="__('membership.groups.contact_email')" :value="$group->contact_email" maxlength="190" /></div>
    </div>
    <x-form.field name="notes" id="{{ $prefix }}-notes" type="textarea" rows="3" :label="__('membership.groups.notes')" :value="$group->notes" :help="__('membership.groups.notes_help')" />
@endif
<x-form.switch name="is_active" :label="__('membership.groups.active')" :checked="$group?->is_active ?? true" :help="__('membership.groups.active_help')" />
