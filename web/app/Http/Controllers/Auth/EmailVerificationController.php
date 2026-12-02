<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class EmailVerificationController extends Controller
{
    /**
     * Ask the user to open the link we emailed. Verified users are sent on.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRouteName());
        }

        return view('auth.verify-email', ['email' => $user->email]);
    }

    /**
     * Handle the link from the email. The signature (route middleware) and the id/hash
     * (EmailVerificationRequest) must match the logged-in user, otherwise 403.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route($request->user()->homeRouteName())
            ->with('status', 'Your email address is verified.');
    }

    /**
     * Send the verification email again.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRouteName());
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::error('Verification email could not be sent', ['user_id' => $user->id, 'error' => $exception->getMessage()]);

            return back()->with('error', 'We could not send the email right now. Please try again in a few minutes.');
        }

        return back()->with('status', 'A new verification link has been sent to your email address.');
    }
}
