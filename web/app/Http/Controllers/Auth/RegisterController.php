<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     */
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Handle registration request.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
            ...Gdpr::registrationRules(), // terms + privacy and minimum age (required), marketing (optional)
        ]);

        // The account and the proof of its terms/privacy acceptance are stored together or not at all.
        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            Gdpr::recordRegistration($user, $request);

            return $user;
        });

        Auth::login($user);

        // Registered sends the verification email. The account exists either way, so a mail failure
        // must not lose it: log the cause and let the user ask for the email again on the next page.
        try {
            event(new Registered($user));
        } catch (Throwable $exception) {
            Log::error('Verification email could not be sent after registration', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            return redirect()->route('verification.notice')
                ->with('error', 'Your account was created, but we could not send the verification email. Use "Send the email again" below.');
        }

        return redirect()->route('verification.notice');
    }
}
