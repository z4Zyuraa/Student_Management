@extends('layouts.guest')

@section('title', 'Register')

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
            <h2>{{ __('Begin a new chapter.') }}</h2>
            <p>{{ __('Build your personal space for learning and growth.') }}</p>
        </div>

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form
            action="{{ route('register.store') }}"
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
                    autocomplete="name"
                    required>
            </div>

            <div class="auth-field">
                <label for="email">{{ __('Email Address') }}</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="Enter your email"
                    autocomplete="email"
                    required>
            </div>

            <div class="auth-field">
                <label for="password">{{ __('Password') }}</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a password"
                    autocomplete="new-password"
                    required>
            </div>

            <div class="auth-field">
                <label for="password_confirmation">
                    {{ __('Confirm Password') }}
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Confirm your password"
                    autocomplete="new-password"
                    required>
            </div>

            <button type="submit" class="auth-submit">
                {{ __('Create Account') }}
                <span>→</span>
            </button>

        </form>

        <div class="auth-divider">
            <span></span>
            <small>{{ __('OR SIGN UP WITH') }}</small>
            <span></span>
        </div>

        <a href="{{ route('google.redirect') }}"
            class="auth-provider-button">
            <span class="google-mark">G</span>
            {{ __('Continue with Google') }}
        </a>

        <a href="{{ route('phone.register') }}"
            class="auth-provider-button">
            <span>✆</span>
            {{ __('Register with Phone') }}
        </a>

        <div class="auth-footer">
            {{ __('Already have an account?') }}

            <a href="{{ route('login') }}">
                {{ __('Sign In') }}
            </a>
        </div>

    </div>

    <div class="auth-bottom">
        © {{ date('Y') }} Do.Add · {{ __('Make room for what matters.') }}
    </div>

</div>

@endsection