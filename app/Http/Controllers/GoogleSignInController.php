<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleSignInController extends Controller
{
    public function show(): View
    {
        return view('bookings.sign-in', [
            'googleReady' => self::googleConfigured(),
            'staffSignIn' => config('app.env') === 'local' || config('resort.staff_password_login'),
        ]);
    }

    public function signInLocalStaff(Request $request): RedirectResponse
    {
        abort_unless(config('app.env') === 'local' || config('resort.staff_password_login'), 404);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'regex:/\A.{1,72}\z/s'],
        ], ['password.regex' => 'Enter your staff password.']);

        $signedIn = Auth::attemptWhen([
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
        ], fn (User $user) => $user->google_id === null && $user->can('manage-bookings'));

        if (! $signedIn) {
            throw ValidationException::withMessages(['email' => 'The staff email or password did not match.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('staff.bookings.index'));
    }

    public function redirect(): RedirectResponse
    {
        abort_unless(self::googleConfigured(), 503, 'Google sign-in has not been configured.');

        return Socialite::driver('google')->enablePKCE()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::googleConfigured(), 503, 'Google sign-in has not been configured.');

        try {
            $profile = Socialite::driver('google')->enablePKCE()->user();
        } catch (InvalidStateException|GuzzleException) {
            return to_route('login')->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);
        }

        $email = Str::lower((string) $profile->getEmail());
        $subject = $profile->getId();
        if (! is_string($subject) || $subject === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || data_get($profile->getRaw(), 'email_verified') !== true) {
            return to_route('login')->withErrors(['google' => 'Sign in with a Google account that has a verified email address.']);
        }

        try {
            $user = User::firstOrCreate(
                ['google_id' => $subject],
                [
                    'name' => Str::limit($profile->getName() ?: $email, 255, ''),
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Str::random(64),
                ],
            );
        } catch (UniqueConstraintViolationException) {
            // A matching email is never enough to link a different Google identity.
            return to_route('login')->withErrors(['google' => 'This email already belongs to a different sign-in.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $destination = $user->can('manage-bookings') ? 'staff.bookings.index' : 'my-bookings.index';

        return redirect()->intended(route($destination));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public static function googleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }
}
