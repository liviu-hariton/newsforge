{{-- Where the person is in the wizard: the step's name, then one segment per step. --}}
<nav class="mb-4" aria-label="{{ __('platform.install.progress') }}">
    <p class="small text-secondary mb-2">
        {{ __('platform.install.step_of', ['number' => $number, 'total' => $total]) }}
        <span aria-hidden="true">·</span>
        <span class="text-body fw-medium">{{ __('platform.install.steps.'.$step) }}</span>
    </p>
    <ol class="nf-install-progress">
        @foreach (array_keys(\App\Modules\Platform\Install\Wizard::STEPS) as $index => $name)
            <li @class(['is-done' => $index + 1 < $number, 'is-current' => $index + 1 === $number]) @if ($index + 1 === $number) aria-current="step" @endif>
                <span class="visually-hidden">{{ __('platform.install.steps.'.$name) }}</span>
            </li>
        @endforeach
    </ol>
</nav>
