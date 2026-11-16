{{-- Where the person is in the wizard. --}}
<ol class="steps steps-counter steps-blue mb-4" aria-label="{{ __('platform.install.progress') }}">
    @foreach (['token', 'environment', 'database', 'owner'] as $index => $name)
        <li @class(['step-item', 'active' => $step === $index + 1]) @if ($step === $index + 1) aria-current="step" @endif>{{ __('platform.install.steps.'.$name) }}</li>
    @endforeach
</ol>
