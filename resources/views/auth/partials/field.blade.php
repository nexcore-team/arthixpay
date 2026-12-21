{{-- One labelled input. Needs: id, name, label, type, autocomplete.
     Optional: value, hint, forgot (adds the "Forgot password?" link), active (false hides server errors). --}}
@php
    $failed = ($active ?? true) && $errors->has($name);
    $isPassword = $type === 'password';
@endphp
<div class="auth-field" data-field>
    <div class="auth-label">
        <label for="{{ $id }}">{{ $label }}</label>
        @if ($forgot ?? false)
            <a href="{{ route('password.request') }}">Forgot password?</a>
        @endif
    </div>
    <div class="auth-input">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value ?? '' }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $isPassword ? 72 : ($type === 'email' ? 150 : 100) }}" @if ($type === 'email') autocapitalize="none" spellcheck="false" @endif @if ($failed) aria-invalid="true" @endif aria-describedby="{{ $id }}-note" required>
        @if ($isPassword)
            <button class="auth-eye" type="button" data-eye aria-label="Show password" aria-pressed="false" hidden><x-icon name="eye" /><x-icon name="eye-off" /></button>
        @endif
    </div>
    <p class="auth-note" id="{{ $id }}-note" data-hint="{{ $hint ?? '' }}">{{ $failed ? $errors->first($name) : ($hint ?? '') }}</p>
</div>
