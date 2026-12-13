<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const SECTIONS = [
        'account',
        'appearance',
        'notifications',
        'study',
        'language',
        'security',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $preferences = $user->preferences()->firstOrCreate([]);
        $section = (string) $request->query('section', 'account');

        if (! in_array($section, self::SECTIONS, true)) {
            $section = 'account';
        }

        return view('settings.index', compact('user', 'preferences', 'section'));
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update([
            'name' => trim($validated['name']),
        ]);

        return $this->redirectToSection('account', __('Account information has been updated.'));
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:light,dark'],
            'accent_color' => ['required', 'in:terracotta,sage,blue'],
        ]);

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update($validated);

        return $this->redirectToSection('appearance', __('Appearance preferences have been saved.'));
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notify_tasks' => ['required', 'boolean'],
            'notify_classes' => ['required', 'boolean'],
            'notify_events' => ['required', 'boolean'],
        ]);

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update([
            'notify_tasks' => $request->boolean('notify_tasks'),
            'notify_classes' => $request->boolean('notify_classes'),
            'notify_events' => $request->boolean('notify_events'),
        ]);

        return $this->redirectToSection('notifications', __('Notification preferences have been saved.'));
    }

    public function updateStudy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'focus_duration_minutes' => ['required', 'integer', 'min:25', 'max:180', 'multiple_of:5'],
            'short_break_minutes' => ['required', 'integer', 'min:1', 'max:30'],
            'long_break_minutes' => ['required', 'integer', 'min:5', 'max:60'],
        ]);

        if ($validated['long_break_minutes'] <= $validated['short_break_minutes']) {
            return back()
                ->withErrors([
                    'long_break_minutes' => __('Long break duration must be longer than short break duration.'),
                ])
                ->withInput();
        }

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update($validated);

        return $this->redirectToSection('study', __('Study preferences have been saved.'));
    }


    public function updateLanguage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:en,id'],
        ]);

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update(['locale' => $validated['locale']]);

        // Render the confirmation in the language the user just selected.
        App::setLocale($validated['locale']);

        return $this->redirectToSection('language', __('Language preference has been updated.'));
    }

    public function updateFocusDuration(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'focus_duration_minutes' => ['required', 'integer', 'min:25', 'max:180', 'multiple_of:5'],
        ]);

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update([
            'focus_duration_minutes' => $validated['focus_duration_minutes'],
        ]);

        return response()->json([
            'saved' => true,
            'focus_duration_minutes' => $preferences->focus_duration_minutes,
        ]);
    }

    private function redirectToSection(string $section, string $message): RedirectResponse
    {
        return redirect()
            ->route('settings.index', ['section' => $section])
            ->with('status', $message);
    }
}
