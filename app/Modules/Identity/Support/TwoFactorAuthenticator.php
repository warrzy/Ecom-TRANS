<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP (RFC 6238) et codes de récupération à usage unique.
 * Les codes de récupération sont stockés sous forme d'empreintes HMAC chiffrées.
 */
final class TwoFactorAuthenticator
{
    private Google2FA $engine;

    public function __construct()
    {
        $this->engine = new Google2FA;
        $this->engine->setWindow(1);
    }

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    public function otpauthUrl(User $user, string $secret): string
    {
        $label = $user->email ?? $user->phone ?? $user->uuid;

        return $this->engine->getQRCodeUrl((string) config('identity.two_factor.issuer'), (string) $label, $secret);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd));

        return $writer->writeString($this->otpauthUrl($user, $secret));
    }

    /**
     * Vérifie un code TOTP et empêche sa réutilisation (même fenêtre de 30 s).
     */
    public function verify(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($code) !== 6) {
            return false;
        }

        $timestep = $this->engine->verifyKeyNewer($secret, $code, $user->two_factor_last_timestep);

        if ($timestep === false) {
            return false;
        }

        $user->forceFill(['two_factor_last_timestep' => $timestep === true ? $this->engine->getTimestamp() : $timestep])->save();

        return true;
    }

    /**
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public function generateRecoveryCodes(): array
    {
        $plain = [];

        for ($i = 0; $i < (int) config('identity.two_factor.recovery_codes', 8); $i++) {
            $plain[] = Str::upper(Str::random(5).'-'.Str::random(5));
        }

        return ['plain' => $plain, 'hashed' => array_map(self::hashRecoveryCode(...), $plain)];
    }

    /**
     * Consomme un code de récupération : true s'il était valide et inutilisé.
     */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $hash = self::hashRecoveryCode($code);
        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public static function hashRecoveryCode(string $code): string
    {
        return hash_hmac('sha256', Str::upper(trim($code)), (string) config('app.key'));
    }

    /**
     * Code TOTP courant (utilisé par les tests et les outils de développement).
     */
    public function currentCode(string $secret): string
    {
        return $this->engine->getCurrentOtp($secret);
    }
}
