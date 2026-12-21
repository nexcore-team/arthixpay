{{-- Messages about the whole form. Messages about one field sit under that field. --}}
@if (session('status'))
    <p class="auth-alert auth-alert-good" role="status"><x-icon name="check" /><span>{{ session('status') }}</span></p>
@endif
@foreach (['login', 'send', 'reset'] as $key)
    @error($key)
        <p class="auth-alert auth-alert-bad" role="alert"><x-icon name="alert" /><span>{{ $message }}</span></p>
    @enderror
@endforeach
