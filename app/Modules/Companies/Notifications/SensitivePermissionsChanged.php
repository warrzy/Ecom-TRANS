<?php

declare(strict_types=1);

namespace App\Modules\Companies\Notifications;

use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Alerte de sécurité : le collaborateur gagne ou perd des droits sensibles
 * (administration, finances, accès support). Sans liste détaillée des droits.
 */
final class SensitivePermissionsChanged extends TransproMailNotification
{
    /**
     * Ressources dont toute modification déclenche une alerte.
     */
    public const SENSITIVE = ['company', 'members', 'roles', 'support_access', 'subscription', 'cash', 'accounting', 'settings'];

    public function __construct(private readonly CompanyMembership $membership, private readonly string $actorName) {}

    /**
     * @param  array<int, string>  $before
     * @param  array<int, string>  $after
     */
    public static function isSensitiveChange(array $before, array $after): bool
    {
        $changed = array_merge(array_diff($before, $after), array_diff($after, $before));
        foreach ($changed as $permission) {
            if (in_array(explode('.', $permission)[0], self::SENSITIVE, true)) {
                return true;
            }
        }

        return false;
    }

    public function template(): string
    {
        return 'member.permissions_changed';
    }

    public function dedupeKey(object $notifiable): string
    {
        return 'permissions-changed:'.$this->membership->id.':'.now()->format('YmdHi');
    }

    public function companyId(): int
    {
        return $this->membership->company_id;
    }

    protected function message(object $notifiable): MailMessage
    {
        $company = $this->membership->company->name;

        return (new MailMessage)
            ->subject("Vos droits ont changé — {$company}")
            ->greeting('Bonjour,')
            ->line("{$this->actorName} a modifié vos rôles dans {$company}. Votre fonction est désormais : {$this->membership->role->label()}.")
            ->action('Voir mon espace', route('space'))
            ->line('Si ce changement vous semble anormal, prévenez immédiatement le propriétaire de la compagnie.');
    }
}
