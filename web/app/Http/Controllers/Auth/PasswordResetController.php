<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    /**
     * Show the "forgot password" form.
     */
    public function showRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Email a password reset link.
     * The answer is the same whether or not the account exists, so the form cannot be used to find registered emails.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        try {
            $status = Password::sendResetLink(['email' => $validated['email']]);
        } catch (Throwable $exception) {
            Log::error('Password reset email could not be sent', ['error' => $exception->getMessage()]);

            return back()->onlyInput('email')
                ->with('error', 'We could not send the email right now. Please try again in a few minutes.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->onlyInput('email')->withErrors(['email' => __($status)]);
        }

        return back()->with('status', 'If an account exists for that email, we have sent a password reset link.');
    }

    /**
     * Show the "choose a new password" form opened from the emailed link.
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Set the new password. The token is single-use and expires (config/auth.php).
     */
    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($validated + ['password_confirmation' => $validated['password']], function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->onlyInput('email')->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Your password has been changed. You can log in now.');
    }
}
