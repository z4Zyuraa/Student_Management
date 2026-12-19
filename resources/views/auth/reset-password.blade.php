@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')

<div class="auth-page">

    @include('components.auth.editorial-panel')
    <div class="auth-card">

        <div class="auth-brand">
            <span class="auth-wordmark">Do.Add</span>
            <small class="auth-brand-caption">STUDENT LIFE, WELL ARRANGED</small>
        </div>

        <div class="auth-heading">
            <span class="auth-eyebrow">{{ __('ACCOUNT RECOVERY') }}</span>
            <h2>{{ __('Create a new password.') }}</h2>
            <p>{{ __('Choose a secure password for your account.') }}</p>
        </div>

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form
            action="{{ route('password.update') }}"
            method="POST"
            class="auth-form">

            @csrf

            <input
                type="hidden"
                name="token"
                value="{{ $request->route('token') }}">

            <div class="auth-field">
                <label for="email">{{ __('Email Address') }}</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $request->email) }}"
                    required>
            </div>

            <div class="auth-field">
                <label for="password">{{ __('New Password') }}</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required>
            </div>

            <div class="auth-field">
                <label for="password_confirmation">
                    {{ __('Confirm New Password') }}
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required>
            </div>

            <button type="submit" class="auth-submit">
                {{ __('Reset Password') }}
                <span>→</span>
            </button>

        </form>

    </div>
</div>

@endsection