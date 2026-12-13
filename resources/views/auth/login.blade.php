@extends('layouts.guest')

@section('title', 'Login')

@section('content')

<div class="auth-page">

    <div class="auth-decoration">
        <span>P3</span>
        <p>{{ __('YOUR PERSONAL ACADEMIC JOURNAL') }}</p>
    </div>

    <div class="auth-card">

        <div class="auth-brand">
            <span class="auth-logo">P3</span>

            <div>
                <h1>Plant3ra</h1>
                <small>STUDENT LIFE HUB</small>
            </div>
        </div>

        <div class="auth-heading">
            <span class="auth-eyebrow">{{ __('WELCOME BACK') }}</span>
            <h2>{{ __('Good to see you again.') }}</h2>
            <p>{{ __('Sign in and continue your journey.') }}</p>
        </div>

        @if (session('status'))
            <div class="auth-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form
            action="{{ route('login.store') }}"
            method="POST"
            class="auth-form">

            @csrf

            <div class="auth-field">
                <label for="email">{{ __('Email Address') }}</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="Enter your email"
                    autocomplete="username"
                    required
                    autofocus>
            </div>

            <div class="auth-field">
                <div class="auth-label-row">
                    <label for="password">{{ __('Password') }}</label>

                    <a href="{{ route('password.request') }}">
                        {{ __('Forgot password?') }}
                    </a>
                </div>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required>
            </div>

            <label class="auth-remember">
                <input type="checkbox" name="remember" value="1">
                <span>{{ __('Remember me') }}</span>
            </label>

            <button type="submit" class="auth-submit">
                {{ __('Sign In') }}
                <span>→</span>
            </button>

        </form>

        <div class="auth-divider">
            <span></span>
            <small>{{ __('OR CONTINUE WITH') }}</small>
            <span></span>
        </div>

        <a href="{{ route('google.redirect') }}"
            class="auth-provider-button">
            <span class="google-mark">G</span>
            {{ __('Continue with Google') }}
        </a>

        <a href="{{ route('phone.login') }}"
            class="auth-provider-button">
            <span>✆</span>
            {{ __('Continue with Phone') }}
        </a>

        <div class="auth-footer">
            {{ __('Don\'t have an account?') }}

            <a href="{{ route('register') }}">
                {{ __('Create Account') }}
            </a>
        </div>

    </div>

    <div class="auth-bottom">
        © {{ date('Y') }} Plant3ra · Made for your student life.
    </div>

</div>

@endsection