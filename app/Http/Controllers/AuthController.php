<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Handles user registration, login with remember-me support,
 * and logout with full session invalidation.
 */
class AuthController extends Controller
{
    /**
     * Show the registration form.
     */
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    /**
     * Handle user registration.
     */
    public function register(Request $request)
    {
        $this->normalizeEmail($request);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            // max:255 bounds the input handed to the hasher; every other
            // register field is already capped at 255. Login deliberately
            // has no cap, so an account created before this limit with a
            // longer password can still sign in.
            'password' => 'required|string|min:8|max:255|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        Auth::login($user);

        // intended(): if the auth middleware bounced this visitor off a
        // page like /poems/create before they chose to register, send
        // them back there instead of always dropping them on the feed.
        return redirect()->intended(route('poems.index'))
            ->with('success', 'Registration successful! Welcome to KavyaSetu.');
    }

    /**
     * Show the login form.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Handle user login.
     */
    public function login(Request $request)
    {
        // Kept for the legacy fallback below: an account registered
        // before normalisation may be stored with mixed case.
        $rawEmail = $request->input('email');
        $this->normalizeEmail($request);

        $request->validate([
            'email' => 'required|string|email|max:255',
            // string: register already requires it, but login only said
            // required, so a crafted password[]= array passed validation
            // and reached Auth::attempt() where a string is expected.
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->filled('remember');

        // Second attempt with the as-typed email only when it differs:
        // on a case-sensitive database (e.g. SQLite) a pre-normalisation
        // mixed-case account would otherwise stop matching at login.
        $authenticated = Auth::attempt($credentials, $remember)
            || (is_string($rawEmail) && $rawEmail !== $credentials['email']
                && Auth::attempt(['email' => $rawEmail, 'password' => $credentials['password']], $remember));

        if ($authenticated) {
            $request->session()->regenerate();
            // intended(): the auth middleware stores the page a logged-out
            // visitor was heading for (e.g. /poems/create); honour it
            // instead of always landing on My Poems.
            return redirect()->intended(route('poems.my'))
                ->with('success', 'Welcome back!');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email', 'remember');
    }

    /**
     * Lowercase the submitted email before validation/storage/lookup.
     *
     * Email uniqueness and login matching otherwise depend on the
     * database collation: MySQL's default is case-insensitive, but
     * SQLite compares case-sensitively, so "Poet@Example.com" and
     * "poet@example.com" could register as two accounts there and a
     * differently-cased login would not match. Non-string input is
     * left alone for the string validation rule to reject.
     */
    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('poems.index')->with('success', 'You have been logged out successfully.');
    }
}
