<?php

namespace App\Http\Controllers\Kiosk;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KioskLoginController extends Controller
{
    /**
     * Show the kiosk login page.
     */
    public function show(Request $request): View|RedirectResponse|Response
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $user->loadMissing('role');

            if ($user->isAdmin() || $user->isOfficer()) {
                if (! $request->session()->get('kiosk_mode', false)) {
                    $request->session()->put('kiosk_mode', true);
                    $request->session()->put('kiosk_authenticated_at', now()->toIso8601String());
                }

                return redirect()->route('kiosk.landing');
            }

            if ($user->isStudentPortalUser()) {
                return redirect()
                    ->route('student.dashboard')
                    ->with('error', 'Only admins and SSG officers can access the attendance kiosk.');
            }
        }

        return response()
            ->view('kiosk.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Handle kiosk authentication.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();
            $user->loadMissing('role');

            // Only admins and officers can access the kiosk
            if (!($user->isAdmin() || $user->isOfficer())) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Only admins and SSG officers can access the attendance kiosk.',
                ]);
            }

            // Check password change requirement
            if ($user->must_change_password) {
                $prefix = $user->isAdmin() ? 'admin' : 'officer';
                return redirect()
                    ->route($prefix.'.profile')
                    ->with('error', 'Please change your temporary password before accessing the kiosk.');
            }

            // Enable kiosk mode
            $request->session()->put('kiosk_mode', true);
            $request->session()->put('kiosk_authenticated_at', now()->toIso8601String());

            return redirect()
                ->intended(route('kiosk.landing'))
                ->with('status', 'Welcome to the attendance kiosk, ' . $user->name . '.');
        }

        return back()
            ->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])
            ->onlyInput('email');
    }

    /**
     * Logout from kiosk.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['kiosk_mode', 'kiosk_authenticated_at']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('kiosk.login')
            ->with('status', 'You have been signed out from the kiosk.');
    }
}
