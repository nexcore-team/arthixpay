{{-- Shown only when the Google keys are set in .env. Save Google's official logo as public/img/google.svg to show it here. --}}
@if (\App\Http\Controllers\Auth\GoogleController::isConfigured())
    <p class="auth-or"><span>or</span></p>
    <a class="auth-button auth-button-plain" href="{{ route('google') }}">
        @if (is_file(public_path('img/google.svg')))
            <img src="{{ asset('img/google.svg') }}" width="20" height="20" alt="">
        @endif
        Continue with Google
    </a>
@endif
