@extends('layouts.guest')

@section('title', 'Phone Registration')

@section('content')

<div class="auth-page">

    @include('components.auth.editorial-panel')

    <div class="auth-card">

        <div class="auth-brand">
            <span class="auth-wordmark">Do.Add</span>
            <small class="auth-brand-caption">STUDENT LIFE, WELL ARRANGED</small>
        </div>

        <div class="auth-heading">
            <span class="auth-eyebrow">{{ __('CREATE YOUR ACCOUNT') }}</span>
            <h2>{{ __('A new chapter begins.') }}</h2>
            <p>{{ __('Register using your mobile phone number.') }}</p>
        </div>

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if (session('status'))
            <div class="auth-success">
                {{ session('status') }}
            </div>
        @endif

        @if (session('pending_phone_registration'))

            <form
                action="{{ route('phone.register.verify') }}"
                method="POST"
                class="auth-form">

                @csrf

                <input
                    type="hidden"
                    name="phone"
                    value="{{ session('pending_phone_registration.phone') }}">

                <div class="auth-otp-info">
                    <span>{{ __('PHONE VERIFICATION') }}</span>
                    <strong>
                        {{ session('pending_phone_registration.phone') }}
                    </strong>
                    <p>{{ __('Enter the six-digit verification code.') }}</p>
                </div>

                <div class="auth-field">
                    <label for="code">{{ __('OTP Code') }}</label>

                    <input
                        type="text"
                        id="code"
                        name="code"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="000000"
                        autocomplete="one-time-code"
                        required>
                </div>

                <button type="submit" class="auth-submit">
                    {{ __('Verify & Create Account') }}
                    <span>→</span>
                </button>

            </form>

            <form
                action="{{ route('phone.register.request') }}"
                method="POST"
                class="auth-resend-form">

                @csrf

                <input
                    type="hidden"
                    name="name"
                    value="{{ session('pending_phone_registration.name') }}">

                <input
                    type="hidden"
                    name="phone"
                    value="{{ session('pending_phone_registration.phone') }}">

                <button type="submit" class="auth-text-button">
                    {{ __('Request a new OTP') }}
                </button>

            </form>

        @else

            <form
                action="{{ route('phone.register.request') }}"
                method="POST"
                class="auth-form">

                @csrf

                <div class="auth-field">
                    <label for="name">{{ __('Full Name') }}</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Enter your name"
                        required>
                </div>

                <div class="auth-field">
                    <label for="phone">{{ __('Phone Number') }}</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="{{ old('phone', '+62') }}"
                        placeholder="+6281234567890"
                        required>

                    <small>{{ __('Use international format, for example +62.') }}</small>
                </div>

                <button type="submit" class="auth-submit">
                    {{ __('Send Verification Code') }}
                    <span>→</span>
                </button>

            </form>

        @endif

        <div class="auth-footer">
            {{ __('Already have an account?') }}

            <a href="{{ route('login') }}">{{ __('Sign In') }}</a>
        </div>

    </div>

    <div class="auth-bottom">
        © {{ date('Y') }} Do.Add · {{ __('Make room for what matters.') }}
    </div>

</div>

@endsection