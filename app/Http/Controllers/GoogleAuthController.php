<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    // Mengarahkan pengguna ke Google
    public function redirect()
    {
        $googleConfig = config('services.google');

        if (
            empty($googleConfig['client_id']) ||
            empty($googleConfig['client_secret'])
        ) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'Google authentication has not been configured yet.',
                ]);
        }

        return Socialite::driver('google')->redirect();
    }

    // Menangani callback dari Google
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {

            report($exception);

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'Google authentication failed. Please try again.',
                ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));

        $emailVerified = filter_var(
            $googleUser->user['email_verified']
                ?? $googleUser->user['verified_email']
                ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if ($googleId === '' || !$email || !$emailVerified) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'A valid Google account with a verified email is required.',
                ]);
        }

        // Cari akun berdasarkan Google ID
        $user = User::where('google_id', $googleId)->first();

        if (!$user) {

            // Periksa apakah email sudah digunakan
            $existingUser = User::whereRaw(
                'LOWER(email) = ?',
                [$email]
            )->first();

            if ($existingUser) {

                // Jangan menghubungkan akun email
                // yang belum memiliki verifikasi.
                if (!$existingUser->email_verified_at) {
                    return redirect()
                        ->route('login')
                        ->withErrors([
                            'google' => 'This email already has an account. Sign in using your original method first.',
                        ]);
                }

                // Pastikan Google ID tidak digunakan akun lain
                if (
                    $existingUser->google_id &&
                    $existingUser->google_id !== $googleId
                ) {
                    return redirect()
                        ->route('login')
                        ->withErrors([
                            'google' => 'This Google account cannot be linked to this email.',
                        ]);
                }

                $user = $existingUser;

                $user->google_id = $googleId;
                $user->save();

            } else {

                // Membuat akun Google baru
                $user = new User();

                $user->name = $googleUser->getName()
                    ?: 'Plant3ra Student';

                $user->email = $email;
                $user->google_id = $googleId;
                $user->email_verified_at = now();

                $user->save();
            }
        }

        // Simpan foto profil Google jika URL yang diberikan menggunakan HTTPS.
        $googleAvatar = $googleUser->getAvatar();

        if (
            is_string($googleAvatar) &&
            filter_var($googleAvatar, FILTER_VALIDATE_URL) &&
            parse_url($googleAvatar, PHP_URL_SCHEME) === 'https'
        ) {
            $user->google_avatar = $googleAvatar;
            $user->save();
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}