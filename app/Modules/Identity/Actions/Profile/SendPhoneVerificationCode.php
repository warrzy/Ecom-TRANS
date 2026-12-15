<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Profile;

use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CodePurpose;
use App\Modules\Identity\Exceptions\OtpDeliveryUnavailable;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\VerificationCodes;

final class SendPhoneVerificationCode
{
    public function __construct(private readonly OtpChannel $sms, private readonly VerificationCodes $codes) {}

    /**
     * @throws OtpDeliveryUnavailable
     */
    public function handle(User $user): void
    {
        if ($user->phone === null) {
            return;
        }

        if (! $this->sms->isAvailable()) {
            throw new OtpDeliveryUnavailable;
        }

        $code = $this->codes->issue($user, CodePurpose::PhoneVerification, $user->phone);
        $this->sms->send($user->phone, "ECOM TRANS : votre code de vérification est {$code}. Il expire dans ".config('identity.codes.ttl_minutes').' minutes.');
    }

    /** Envoi « au mieux » (inscription) : sans fournisseur, l'utilisateur pourra réessayer plus tard. */
    public function handleQuietly(User $user): bool
    {
        try {
            $this->handle($user);

            return true;
        } catch (OtpDeliveryUnavailable) {
            return false;
        }
    }
}
