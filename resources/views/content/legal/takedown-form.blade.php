{{-- The editor's legal takedown box (legal.manage): reason, reference, note, public notice. --}}
<details class="nf-panel__group mt-3" @if ($errors->takedown->any()) open @endif>
    <summary class="h5 text-danger mb-2"><x-icon name="lock" :size="16" class="me-1" />{{ __('content.takedown.open') }}</summary>
    <p class="small text-secondary">{{ __('content.takedown.help') }}</p>
    <x-form.field name="reason" id="f-takedown-reason" type="select" bag="takedown" form="takedown-form" :label="__('content.takedown.reason')" required>
        @foreach (\App\Modules\Content\Data\TakedownReason::cases() as $reason)
            <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
        @endforeach
    </x-form.field>
    <x-form.field name="reference" id="f-takedown-reference" bag="takedown" form="takedown-form" :label="__('content.takedown.reference')" maxlength="200" :help="__('content.takedown.reference_help')" />
    <x-form.field name="note" id="f-takedown-note" type="textarea" rows="3" bag="takedown" form="takedown-form" :label="__('content.takedown.note')" maxlength="5000" required :help="__('content.takedown.note_help')" />
    {{-- Outside the story's form: the switch posts with the takedown only. --}}
    <div class="mb-3">
        <label class="form-check form-switch mb-0" for="f-takedown-notice">
            <input id="f-takedown-notice" type="checkbox" role="switch" name="public_notice" value="1" form="takedown-form" class="form-check-input" aria-describedby="f-takedown-notice-help" @checked(old('public_notice', '1') === '1')>
            <span class="form-check-label">{{ __('content.takedown.public_notice') }}</span>
            <span class="form-check-description" id="f-takedown-notice-help">{{ __('content.takedown.public_notice_help') }}</span>
        </label>
    </div>
    <button type="submit" form="takedown-form" class="btn btn-outline-danger w-100">{{ __('content.takedown.submit') }}</button>
</details>
