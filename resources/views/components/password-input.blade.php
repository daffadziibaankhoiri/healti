@props(['id', 'name', 'label', 'error' => null, 'hint' => null])

<div class="auth-field">
    <label class="auth-label" for="{{ $id }}">{{ $label }}</label>
    <div class="auth-input-wrap">
        <input id="{{ $id }}" name="{{ $name }}" type="password" required
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
            {{ $attributes->class('auth-input has-toggle') }}>
        <button type="button" class="auth-toggle" data-password-toggle aria-label="Tampilkan {{ strtolower($label) }}" aria-pressed="false">
            <x-icon name="eye" /><x-icon name="eye-off" hidden />
        </button>
    </div>
    @if ($error)
        <p class="auth-field-error" id="{{ $id }}-error"><x-icon name="alert-circle" /> <span>{{ $error }}</span></p>
    @elseif ($hint)
        <p class="auth-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
</div>
