{{-- The outcome of the last action (session "status"), in the admin's words. --}}
@php
    $status = session('status');
    $tones = [
        'two-factor-required' => 'warning',
        'two-factor-authentication-enabled' => 'info',
        'two-factor-authentication-confirmed' => 'success',
        'two-factor-authentication-disabled' => 'info',
        'recovery-codes-generated' => 'success',
        'profile-information-updated' => 'success',
        'password-updated' => 'success',
        'demo-locked' => 'warning',
    ];
@endphp
@if (is_string($status) && $status !== '')
    <x-alert :tone="$tones[$status] ?? 'success'">{{ isset($tones[$status]) ? __('platform.status.'.$status) : $status }}</x-alert>
@endif
