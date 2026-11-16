{{-- The shared confirmation for destructive actions (resources/js/admin/confirm.js). --}}
<div class="modal fade" id="nf-confirm" tabindex="-1" aria-labelledby="nf-confirm-title" aria-describedby="nf-confirm-message" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-status bg-danger"></div>
            <div class="modal-body text-center py-4">
                <x-icon name="alert-triangle" :size="32" class="text-danger mb-2" />
                <h2 class="h3" id="nf-confirm-title">{{ __('platform.confirm.title') }}</h2>
                <p class="text-secondary mb-0" id="nf-confirm-message" data-nf-confirm-message></p>
            </div>
            <div class="modal-footer">
                <div class="row w-100 g-2 m-0">
                    <div class="col"><button type="button" class="btn w-100" data-bs-dismiss="modal">{{ __('platform.confirm.cancel') }}</button></div>
                    <div class="col"><button type="button" class="btn btn-danger w-100" data-nf-confirm-button data-default="{{ __('platform.confirm.continue') }}">{{ __('platform.confirm.continue') }}</button></div>
                </div>
            </div>
        </div>
    </div>
</div>
