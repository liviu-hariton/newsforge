{{-- The signed-in person's account. Forms post to Fortify; errors come back in named bags. --}}
<x-layouts.admin :title="__('platform.security.title')">
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-lg-6">
            <section class="card" aria-labelledby="security-2fa">
                <div class="card-header">
                    <h2 class="card-title" id="security-2fa">{{ __('platform.security.two_factor') }}</h2>
                    <div class="card-actions">
                        @if ($twoFactorEnabled)
                            <x-status-badge tone="success">{{ __('platform.security.two_factor_on') }}</x-status-badge>
                        @else
                            <x-status-badge tone="warning">{{ __('platform.security.two_factor_off') }}</x-status-badge>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if ($twoFactorEnabled)
                        <p class="text-secondary">{{ __('platform.security.two_factor_on_text') }}</p>
                        <details @if (session('status') === 'two-factor-authentication-confirmed' || session('status') === 'recovery-codes-generated') open @endif>
                            <summary class="mb-2">{{ __('platform.security.recovery_codes') }}</summary>
                            <p class="text-secondary small">{{ __('platform.security.recovery_codes_text') }}</p>
                            <ul class="list-unstyled font-monospace row row-cols-2 g-1 mb-3">
                                @foreach ($recoveryCodes as $code)
                                    <li class="col">{{ $code }}</li>
                                @endforeach
                            </ul>
                            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                                @csrf
                                <button type="submit" class="btn">{{ __('platform.security.regenerate_codes') }}</button>
                            </form>
                        </details>
                    @elseif ($twoFactorPending)
                        <p>{{ __('platform.security.scan_text') }}</p>
                        <div class="d-flex flex-wrap gap-4 align-items-start mb-3">
                            <div class="bg-white p-2 rounded border" role="img" aria-label="{{ __('platform.security.qr_label') }}">{!! $qrCode !!}</div>
                            <div>
                                <div class="text-secondary small">{{ __('platform.security.setup_key') }}</div>
                                <div class="font-monospace">{{ $setupKey }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('two-factor.confirm') }}" novalidate>
                            @csrf
                            <x-form.field name="code" id="f-2fa-code" bag="confirmTwoFactorAuthentication" :label="__('platform.auth.challenge_code')" inputmode="numeric" autocomplete="one-time-code" class="nf-num" required />
                            <button type="submit" class="btn btn-primary">{{ __('platform.security.confirm_two_factor') }}</button>
                        </form>
                    @else
                        <p>{{ __('platform.security.two_factor_off_text') }}</p>
                        <form method="POST" action="{{ route('two-factor.enable') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">{{ __('platform.security.enable_two_factor') }}</button>
                        </form>
                    @endif
                </div>
                @if ($twoFactorEnabled && ! $twoFactorRequired)
                    <div class="card-footer">
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost-danger">{{ __('platform.security.disable_two_factor') }}</button>
                        </form>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card mb-3" aria-labelledby="security-profile">
                <div class="card-header"><h2 class="card-title" id="security-profile">{{ __('platform.security.profile') }}</h2></div>
                <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <x-form.field name="name" id="f-profile-name" bag="updateProfileInformation" :label="__('platform.security.name')" :value="$user->name" autocomplete="name" required />
                        <x-form.field name="email" id="f-profile-email" type="email" bag="updateProfileInformation" :label="__('platform.security.email')" :value="$user->email" autocomplete="username" required />
                    </div>
                    <div class="card-footer text-end">
                        <button type="submit" class="btn">{{ __('platform.security.save_profile') }}</button>
                    </div>
                </form>
            </section>

            <section class="card" aria-labelledby="security-password">
                <div class="card-header"><h2 class="card-title" id="security-password">{{ __('platform.security.password') }}</h2></div>
                <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <x-form.field name="current_password" id="f-pw-current" type="password" bag="updatePassword" :label="__('platform.security.current_password')" autocomplete="current-password" required />
                        <x-form.field name="password" id="f-pw-new" type="password" bag="updatePassword" :label="__('platform.security.password')" :help="__('platform.auth.password_rule')" autocomplete="new-password" required />
                        <x-form.field name="password_confirmation" id="f-pw-confirm" type="password" bag="updatePassword" :label="__('platform.security.password_confirmation')" autocomplete="new-password" required />
                    </div>
                    <div class="card-footer text-end">
                        <button type="submit" class="btn">{{ __('platform.security.save_password') }}</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
