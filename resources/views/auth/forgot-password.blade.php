@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')

<div class="auth-page">
    <div class="auth-card">

        <div class="auth-brand">
            <span class="auth-logo">Z</span>
            <div>
                <h1>Zenora</h1>
                <small>STUDENT LIFE HUB</small>
            </div>
        </div>

        <div class="auth-heading">
            <span class="auth-eyebrow">{{ __('ACCOUNT RECOVERY') }}</span>
            <h2>{{ __('Forgot your password?') }}</h2>
            <p>{{ __('Enter your email and we\'ll send a reset link.') }}</p>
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
            action="{{ route('password.email') }}"
            method="POST"
            class="auth-form">

            @csrf

            <div class="auth-field">
                <label for="email">{{ __('Email Address') }}</label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    placeholder="Enter your registered email"
                    required>
            </div>

            <button type="submit" class="auth-submit">
                {{ __('Send Reset Link') }}
                <span>→</span>
            </button>

        </form>

        <div class="auth-footer">
            <a href="{{ route('login') }}">{{ __('Back to Login') }}</a>
        </div>

    </div>
</div>

@endsection