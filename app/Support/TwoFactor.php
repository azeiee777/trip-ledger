<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Two-step sign-in with an authenticator app (TOTP, RFC 6238), plus
 * single-use recovery codes for when the phone is lost.
 */
class TwoFactor
{
    private Google2FA $engine;

    public function __construct()
    {
        $this->engine = new Google2FA;
    }

    public function newSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    /** @return list<string> */
    public function newRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    public function setupUrl(User $user, string $secret): string
    {
        return $this->engine->getQRCodeUrl(config('app.name'), $user->email, $secret);
    }

    public function qrSvg(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(188, 1), new SvgImageBackEnd)))->writeString($url);

        // Drop the XML declaration so the SVG can sit inside the page
        return trim(preg_replace('/^<\?xml[^>]*>/', '', $svg));
    }

    /**
     * Checks a six-digit code from the app. A code is accepted once only, so a
     * code seen over someone's shoulder cannot be used again.
     */
    public function verify(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);

        if (strlen($code) !== 6) {
            return false;
        }

        $key = 'two-factor-last:'.$user->id;
        $step = $this->engine->verifyKeyNewer($secret, $code, (int) Cache::get($key, 0), 1);

        if ($step === false) {
            return false;
        }

        Cache::put($key, $step, now()->addMinutes(10));

        return true;
    }

    /** Uses up a recovery code. Returns false if it is not one of the user's codes. */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(preg_replace('/\s+/', '', $code));
        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $i => $known) {
            if (hash_equals($known, $code)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
