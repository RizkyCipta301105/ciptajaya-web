<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        if (! $isAdmin) {
            $intended = (string) $request->session()->get('url.intended', '');
            $intendedPath = (string) (parse_url($intended, PHP_URL_PATH) ?? '');
            if (Str::startsWith($intendedPath, '/admin')) {
                $request->session()->forget('url.intended');
            }
        }

        $target = $isAdmin
            ? route('admin.dashboard', absolute: false)
            : route('home', absolute: false).'?verified=1';

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($target);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended($target);
    }
}
