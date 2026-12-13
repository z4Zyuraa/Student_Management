@extends('layouts.app')

@section('title', __('Settings'))

@section('content')
@php
    $sections = [
        'account' => ['label' => __('Account'), 'description' => __('Your profile details'), 'icon' => 'user'],
        'appearance' => ['label' => __('Appearance'), 'description' => __('Theme and accent'), 'icon' => 'palette'],
        'notifications' => ['label' => __('Notifications'), 'description' => __('Reminder preferences'), 'icon' => 'bell'],
        'study' => ['label' => __('Study preferences'), 'description' => __('Pomodoro durations'), 'icon' => 'timer'],
        'language' => ['label' => __('Language'), 'description' => __('Language & Region'), 'icon' => 'globe'],
        'security' => ['label' => __('Privacy & Security'), 'description' => __('Sign-in and account status'), 'icon' => 'shield'],
    ];
    $initial = mb_strtoupper(mb_substr($user->name ?: 'S', 0, 1));
@endphp

<section class="settings-page">
    <div class="page-heading settings-page-heading">
        <div>
            <span class="eyebrow">{{ __('MAKE IT YOURS') }}</span>
            <h1>{{ __('Settings') }}</h1>
            <p>{{ __('Personalize your Plant3ra workspace and study routine.') }}</p>
        </div>
        <span class="settings-saved-label">
            <span></span>
            {{ __('SAVED PER ACCOUNT') }}
        </span>
    </div>

    @if (session('status'))
        <div class="settings-flash" role="status">{{ session('status') }}</div>
    @endif

    <div class="settings-layout">
        <aside class="settings-sidebar" aria-label="Settings sections">
            <div class="settings-sidebar-heading">{{ __('PREFERENCES') }}</div>
            <nav class="settings-section-nav">
                @foreach ($sections as $key => $item)
                    <a href="{{ route('settings.index', ['section' => $key]) }}"
                        class="settings-section-link {{ $section === $key ? 'is-active' : '' }}">
                        <span class="settings-section-icon" aria-hidden="true">
                            @if ($key === 'language')
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
                            @elseif ($key === 'account')
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.2 3.1-4.8 7-4.8s6.2 1.6 7 4.8"/></svg>
                            @elseif ($key === 'appearance')
                                <svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18h1.2a2 2 0 0 0 1.4-3.4 1.8 1.8 0 0 1 1.3-3.1H18a3 3 0 0 0 3-3C21 6.8 17 3 12 3Z"/><path d="M7.5 10h.01M10 7h.01M15 7.5h.01"/></svg>
                            @elseif ($key === 'notifications')
                                <svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                            @elseif ($key === 'study')
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            @else
                                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                            @endif
                        </span>
                        <span class="settings-section-copy">
                            <strong>{{ $item['label'] }}</strong>
                            <small>{{ $item['description'] }}</small>
                        </span>
                        <span class="settings-section-arrow">›</span>
                    </a>
                @endforeach
            </nav>
            <div class="settings-sidebar-note">
                <span class="settings-note-mark">P</span>
                <p>{{ __('Your preferences follow your account across your Plant3ra workspace.') }}</p>
            </div>
        </aside>

        <div class="settings-content">
            @if ($section === 'account')
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('YOUR IDENTITY') }}</span>
                            <h2>{{ __('Account settings') }}</h2>
                            <p>{{ __('Manage the personal information shown in your workspace.') }}</p>
                        </div>
                        <span class="settings-heading-icon">✦</span>
                    </div>

                    <div class="settings-profile-summary">
                        @if ($user->google_avatar)
                            <img src="{{ $user->google_avatar }}" alt="{{ __('Profile photo') }}" class="settings-profile-avatar" referrerpolicy="no-referrer">
                        @else
                            <span class="settings-profile-avatar settings-profile-initial">{{ $initial }}</span>
                        @endif
                        <div>
                            <strong>{{ $user->name }}</strong>
                            <span>{{ $user->email ?: __('No email address added') }}</span>
                            <small>{{ $user->google_id ? __('Google account connected') : __('Plant3ra account') }}</small>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('settings.account.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <div class="settings-field">
                            <label for="settings-name">{{ __('Display name') }}</label>
                            <input id="settings-name" name="name" type="text" maxlength="255" value="{{ old('name', $user->name) }}" required>
                            @error('name') <small class="settings-error">{{ $message }}</small> @enderror
                            <small class="settings-field-help">{{ __('This name is shown in your Plant3ra profile and workspace.') }}</small>
                        </div>

                        <div class="settings-field">
                            <label for="settings-email">{{ __('Email address') }}</label>
                            <input id="settings-email" type="email" value="{{ $user->email }}" disabled>
                            <small class="settings-field-help">{{ __('Your sign-in email is read-only here to protect your linked identity.') }}</small>
                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-button">{{ __('Save changes') }} <span>↗</span></button>
                        </div>
                    </form>
                </section>

            @elseif ($section === 'appearance')
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('WORKSPACE LOOK') }}</span>
                            <h2>{{ __('Appearance') }}</h2>
                            <p>{{ __('Choose the atmosphere and accent used across Plant3ra.') }}</p>
                        </div>
                        <span class="settings-heading-icon">◐</span>
                    </div>

                    <form method="POST" action="{{ route('settings.appearance.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <fieldset class="settings-choice-group">
                            <legend>{{ __('Color mode') }}</legend>
                            <div class="settings-theme-options">
                                <label class="settings-theme-option">
                                    <input type="radio" name="theme" value="light" @checked(old('theme', $preferences->theme) === 'light')>
                                    <span class="settings-theme-preview settings-theme-preview-light"><i></i><i></i><i></i></span>
                                    <strong>{{ __('Light') }}</strong>
                                    <small>{{ __('Warm paper and soft cream') }}</small>
                                </label>
                                <label class="settings-theme-option">
                                    <input type="radio" name="theme" value="dark" @checked(old('theme', $preferences->theme) === 'dark')>
                                    <span class="settings-theme-preview settings-theme-preview-dark"><i></i><i></i><i></i></span>
                                    <strong>{{ __('Dark') }}</strong>
                                    <small>{{ __('Quiet tones for low light') }}</small>
                                </label>
                            </div>
                            @error('theme') <small class="settings-error">{{ $message }}</small> @enderror
                        </fieldset>

                        <fieldset class="settings-choice-group">
                            <legend>{{ __('Accent color') }}</legend>
                            <div class="settings-accent-options">
                                <label class="settings-accent-option">
                                    <input type="radio" name="accent_color" value="terracotta" @checked(old('accent_color', $preferences->accent_color) === 'terracotta')>
                                    <span class="settings-accent-swatch accent-terracotta"></span>
                                    <span><strong>{{ __('Terracotta') }}</strong><small>{{ __('Original Plant3ra') }}</small></span>
                                </label>
                                <label class="settings-accent-option">
                                    <input type="radio" name="accent_color" value="sage" @checked(old('accent_color', $preferences->accent_color) === 'sage')>
                                    <span class="settings-accent-swatch accent-sage"></span>
                                    <span><strong>{{ __('Sage') }}</strong><small>{{ __('Calm and grounded') }}</small></span>
                                </label>
                                <label class="settings-accent-option">
                                    <input type="radio" name="accent_color" value="blue" @checked(old('accent_color', $preferences->accent_color) === 'blue')>
                                    <span class="settings-accent-swatch accent-blue"></span>
                                    <span><strong>{{ __('Dusty blue') }}</strong><small>{{ __('Soft and focused') }}</small></span>
                                </label>
                            </div>
                            @error('accent_color') <small class="settings-error">{{ $message }}</small> @enderror
                        </fieldset>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-button">{{ __('Save appearance') }} <span>↗</span></button>
                        </div>
                    </form>
                </section>

            @elseif ($section === 'notifications')
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('STAY IN THE LOOP') }}</span>
                            <h2>{{ __('Notification preferences') }}</h2>
                            <p>{{ __('Choose which reminders appear in your header notification center.') }}</p>
                        </div>
                        <span class="settings-heading-icon">♧</span>
                    </div>

                    <form method="POST" action="{{ route('settings.notifications.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <label class="settings-toggle-row">
                            <span class="settings-toggle-copy"><strong>{{ __('Task deadlines') }}</strong><small>{{ __('Upcoming and overdue tasks that are not completed.') }}</small></span>
                            <span class="settings-toggle-control"><input type="hidden" name="notify_tasks" value="0"><input type="checkbox" name="notify_tasks" value="1" @checked(old('notify_tasks', $preferences->notify_tasks))><i></i></span>
                        </label>
                        <label class="settings-toggle-row">
                            <span class="settings-toggle-copy"><strong>{{ __('Class schedule') }}</strong><small>{{ __('Upcoming classes from your active semester.') }}</small></span>
                            <span class="settings-toggle-control"><input type="hidden" name="notify_classes" value="0"><input type="checkbox" name="notify_classes" value="1" @checked(old('notify_classes', $preferences->notify_classes))><i></i></span>
                        </label>
                        <label class="settings-toggle-row">
                            <span class="settings-toggle-copy"><strong>{{ __('Calendar events') }}</strong><small>{{ __('Personal events, exams, and other calendar activities.') }}</small></span>
                            <span class="settings-toggle-control"><input type="hidden" name="notify_events" value="0"><input type="checkbox" name="notify_events" value="1" @checked(old('notify_events', $preferences->notify_events))><i></i></span>
                        </label>
                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-button">{{ __('Save notifications') }} <span>↗</span></button>
                        </div>
                    </form>
                </section>

            @elseif ($section === 'study')
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('BUILD YOUR RHYTHM') }}</span>
                            <h2>{{ __('Study preferences') }}</h2>
                            <p>{{ __('Set the Pomodoro durations used by your Study Planner.') }}</p>
                        </div>
                        <span class="settings-heading-icon">◷</span>
                    </div>

                    <form method="POST" action="{{ route('settings.study.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <div class="settings-duration-grid">
                            <div class="settings-field">
                                <label for="focus-duration-setting">{{ __('Focus duration') }}</label>
                                <div class="settings-number-input"><input id="focus-duration-setting" name="focus_duration_minutes" type="number" min="25" max="180" step="5" value="{{ old('focus_duration_minutes', $preferences->focus_duration_minutes) }}" required><span>min</span></div>
                                <small class="settings-field-help">{{ __('Minimum 25 minutes, in 5-minute steps.') }}</small>
                                @error('focus_duration_minutes') <small class="settings-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="settings-field">
                                <label for="short-break-setting">{{ __('Short break') }}</label>
                                <div class="settings-number-input"><input id="short-break-setting" name="short_break_minutes" type="number" min="1" max="30" value="{{ old('short_break_minutes', $preferences->short_break_minutes) }}" required><span>min</span></div>
                                <small class="settings-field-help">{{ __('Between 1 and 30 minutes.') }}</small>
                                @error('short_break_minutes') <small class="settings-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="settings-field">
                                <label for="long-break-setting">{{ __('Long break') }}</label>
                                <div class="settings-number-input"><input id="long-break-setting" name="long_break_minutes" type="number" min="5" max="60" value="{{ old('long_break_minutes', $preferences->long_break_minutes) }}" required><span>min</span></div>
                                <small class="settings-field-help">{{ __('Between 5 and 60 minutes, longer than the short break.') }}</small>
                                @error('long_break_minutes') <small class="settings-error">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="settings-info-note"><strong>{{ __('Good to know') }}</strong><span>{{ __('Changes are saved to your account and will also be used by the Study Planner timer.') }}</span></div>
                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-button">{{ __('Save study preferences') }} <span>↗</span></button>
                        </div>
                    </form>
                </section>

            @elseif ($section === 'language')
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('LANGUAGE & REGION') }}</span>
                            <h2>{{ __('Language') }}</h2>
                            <p>{{ __('Choose your preferred language for Plant3ra.') }}</p>
                        </div>
                        <span class="settings-heading-icon" aria-hidden="true">文A</span>
                    </div>

                    <form method="POST" action="{{ route('settings.language.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <div class="settings-field settings-language-field">
                            <label for="settings-locale">{{ __('Interface language') }}</label>
                            <select id="settings-locale" name="locale" required>
                                <option value="en" @selected(old('locale', $preferences->locale ?? 'en') === 'en')>{{ __('English') }}</option>
                                <option value="id" @selected(old('locale', $preferences->locale ?? 'en') === 'id')>{{ __('Bahasa Indonesia') }}</option>
                            </select>
                            <small class="settings-field-help">{{ __('Your language preference is saved to your account.') }}</small>
                            @error('locale') <small class="settings-error">{{ $message }}</small> @enderror
                        </div>
                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-button">{{ __('Save language') }} <span>↗</span></button>
                        </div>
                    </form>
                </section>

            @else
                <section class="settings-card">
                    <div class="settings-card-heading">
                        <div>
                            <span class="settings-card-kicker">{{ __('YOUR ACCOUNT, YOUR DATA') }}</span>
                            <h2>{{ __('Privacy & security') }}</h2>
                            <p>{{ __('Review how your Plant3ra account is connected and protected.') }}</p>
                        </div>
                        <span class="settings-heading-icon">◇</span>
                    </div>

                    <div class="settings-security-list">
                        <div class="settings-security-row">
                            <span class="settings-security-icon">◎</span>
                            <span><strong>{{ __('Sign-in method') }}</strong><small>{{ $user->google_id ? __('Google account') : ($user->phone ? __('Phone number') : __('Email and password')) }}</small></span>
                            <em class="settings-status-pill">{{ $user->google_id ? __('CONNECTED') : __('ACTIVE') }}</em>
                        </div>
                        <div class="settings-security-row">
                            <span class="settings-security-icon">✉</span>
                            <span><strong>{{ __('Email verification') }}</strong><small>{{ $user->email_verified_at ? __('Your email address is verified.') : __('Your email address is not verified.') }}</small></span>
                            <em class="settings-status-pill {{ $user->email_verified_at ? '' : 'is-muted' }}">{{ $user->email_verified_at ? __('VERIFIED') : __('NOT VERIFIED') }}</em>
                        </div>
                        <div class="settings-security-row">
                            <span class="settings-security-icon">⌑</span>
                            <span><strong>{{ __('Two-factor authentication') }}</strong><small>{{ $user->two_factor_confirmed_at ? __('Two-factor authentication is enabled.') : __('Two-factor authentication is not currently enabled.') }}</small></span>
                            <em class="settings-status-pill {{ $user->two_factor_confirmed_at ? '' : 'is-muted' }}">{{ $user->two_factor_confirmed_at ? __('ENABLED') : __('INACTIVE') }}</em>
                        </div>
                    </div>

                    <div class="settings-info-note"><strong>{{ __('Account data') }}</strong><span>{{ __('Your academic, task, finance, calendar, and study records are scoped to your signed-in Plant3ra account.') }}</span></div>

                    <div class="settings-security-action">
                        <div><strong>{{ __('Sign out from this device') }}</strong><small>{{ __('End the current Plant3ra session on this browser.') }}</small></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="settings-logout-button">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
</section>
@endsection
