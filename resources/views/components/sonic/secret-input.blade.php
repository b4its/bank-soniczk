@props([
    'id',
    'name',
    'label' => 'value',
    'placeholder' => '••••••••',
    'required' => true,
    'inputmode' => null,
    'maxlength' => null,
    'autocomplete' => null,
    'inputClass' => '',
])

<div class="relative mt-2 flex items-stretch">
    <input
        id="{{ $id }}"
        type="password"
        name="{{ $name }}"
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => "sonic-input pr-12 {$inputClass}"]) }}
    >
    <button
        type="button"
        data-secret-toggle="{{ $id }}"
        data-secret-label="{{ $label }}"
        aria-controls="{{ $id }}"
        aria-pressed="false"
        aria-label="Show {{ $label }}"
        title="Show {{ $label }}"
        class="absolute inset-y-px right-px flex w-10 items-center justify-center border-l border-hairline bg-paper text-ink-muted transition-colors hover:bg-sand-soft hover:text-plum"
    >
        <x-sonic.eye-icon :closed="true" :toggleable="true" />
    </button>
</div>
