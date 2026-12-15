<?php

declare(strict_types=1);

namespace App\Modules\Companies\Notifications;

use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/** Suspension, réactivation ou révocation de l'accès à une compagnie. */
final class MembershipStatusChanged extends TransproMailNotification
{
    public function __construct(private readonly CompanyMembership $membership, private readonly MembershipStatus $status) {}

    public function template(): string
    {
        return 'member.'.match ($this->status) {
            MembershipStatus::Active => 'reactivated',
            MembershipStatus::Suspended => 'suspended',
            MembershipStatus::Revoked => 'revoked',
        };
    }

    public function dedupeKey(object $notifiable): string
    {
        return 'membership-status:'.$this->membership->id.':'.$this->status->value.':'.now()->format('YmdHi');
    }

    public function companyId(): int
    {
        return $this->membership->company_id;
    }

    protected function message(object $notifiable): MailMessage
    {
        $company = $this->membership->company->name;
        $mail = (new MailMessage)->greeting('Bonjour,');

        return match ($this->status) {
            MembershipStatus::Suspended => $mail->subject("Accès suspendu — {$company}")
                ->line("Votre accès à l'espace {$company} est suspendu.")
                ->line('Vos autres compagnies et votre compte personnel restent accessibles. Rapprochez-vous de votre responsable pour en savoir plus.'),
            MembershipStatus::Active => $mail->subject("Accès réactivé — {$company}")
                ->line("Votre accès à l'espace {$company} est réactivé.")
                ->action('Ouvrir mon espace', route('space')),
            MembershipStatus::Revoked => $mail->subject("Accès retiré — {$company}")
                ->line("Votre accès à l'espace {$company} a été retiré.")
                ->line('Votre compte personnel TRANSPRO reste actif.'),
        };
    }
}
