<?php

declare(strict_types=1);

namespace App\Modules\Companies\Access;

use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\PlatformRole;

/**
 * Génère docs/PERMISSIONS_MATRIX.md depuis le catalogue (source unique).
 * Un test vérifie que le document versionné est à jour.
 */
final class PermissionsMatrixDocument
{
    private const ABBR = [
        'view' => 'C', 'create' => 'Cr', 'update' => 'M', 'delete' => 'S', 'validate' => 'V',
        'cancel' => 'A', 'export' => 'E', 'print' => 'I', 'refund' => 'R', 'administer' => 'Adm',
    ];

    public static function render(): string
    {
        $out = [];
        $out[] = '# Matrice des permissions';
        $out[] = '';
        $out[] = '> Document généré par `php artisan access:matrix > docs/PERMISSIONS_MATRIX.md` depuis `app/Modules/Companies/Access` (source unique). Ne pas modifier à la main : un test vérifie qu\'il est à jour.';
        $out[] = '';
        $out[] = 'Légende des actions : '.implode(' · ', array_map(fn (string $a, string $abbr): string => "**{$abbr}** = ".PermissionCatalog::ACTIONS[$a], array_keys(self::ABBR), self::ABBR)).'.';
        $out[] = '';
        $out[] = '« Disponible » indique si le module correspondant est développé ; les autres permissions sont préparées et ne donnent accès à aucun écran.';
        $out[] = '';
        $out[] = '## Rôles de compagnie (21)';
        $out[] = '';

        $roles = CompanyRole::cases();
        $out[] = '| Ressource | Disponible | '.implode(' | ', array_map(fn (CompanyRole $r): string => $r->label(), $roles)).' |';
        $out[] = '| --- | --- | '.implode(' | ', array_fill(0, count($roles), '---')).' |';
        foreach (PermissionCatalog::RESOURCES as $resource => $definition) {
            $cells = [];
            foreach ($roles as $role) {
                $granted = array_values(array_filter($definition['actions'], fn (string $a): bool => in_array("{$resource}.{$a}", RoleMatrix::permissionsFor($role), true)));
                $cells[] = $granted === [] ? '—' : ($granted === $definition['actions'] ? 'Tout' : implode(' ', array_map(fn (string $a): string => self::ABBR[$a], $granted)));
            }
            $out[] = "| {$definition['label']} (`{$resource}`) | ".($definition['available'] ? 'oui' : 'non').' | '.implode(' | ', $cells).' |';
        }

        $out[] = '';
        $out[] = '## Voyageur';
        $out[] = '';
        $out[] = 'Le voyageur est un compte client (`account_type = traveler`), sans rôle de compagnie : il n\'accède qu\'à ses propres données (espace `/voyageur`, LOOP 22).';
        $out[] = '';
        $out[] = '## Rôles de plateforme ECOM TOUCH';
        $out[] = '';
        $out[] = 'Aucun de ces rôles ne donne accès aux données métier des compagnies (accès support temporaire uniquement, accordé par la compagnie).';
        $out[] = '';
        $platform = PlatformRole::cases();
        $out[] = '| Permission | '.implode(' | ', array_map(fn (PlatformRole $r): string => $r->label(), $platform)).' |';
        $out[] = '| --- | '.implode(' | ', array_fill(0, count($platform), '---')).' |';
        foreach (PlatformRole::catalog() as $permission => $label) {
            $out[] = "| {$label} (`{$permission}`) | ".implode(' | ', array_map(fn (PlatformRole $r): string => in_array($permission, $r->permissions(), true) ? 'oui' : '—', $platform)).' |';
        }

        return implode("\n", $out)."\n";
    }
}
