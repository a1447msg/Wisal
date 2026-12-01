<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * Lightweight bot protection without third-party trackers:
 *  - a hidden honeypot field ("website") that humans leave empty;
 *  - an encrypted render timestamp: submissions faster than 3 seconds or older
 *    than 6 hours are rejected. Combined with per-IP rate limiting (public-forms).
 */
class SpamGuard
{
    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    public static function check(Request $request): void
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['form' => __('site.validation.spam')]);
        }
        try {
            $ts = (int) Crypt::decryptString((string) $request->input('form_ts'));
        } catch (\Throwable) {
            throw ValidationException::withMessages(['form' => __('site.validation.expired')]);
        }
        $age = time() - $ts;
        if ($age < (int) config('wisal.min_form_seconds', 3) || $age > 6 * 3600) {
            throw ValidationException::withMessages(['form' => __('site.validation.expired')]);
        }
    }
}
