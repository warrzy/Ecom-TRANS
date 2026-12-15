<?php

declare(strict_types=1);

namespace App\Modules\Companies\Access;

/**
 * Catalogue des permissions métier d'une compagnie : « ressource.action ».
 * Seules les combinaisons qui ont un sens métier existent. Les permissions
 * sont globales ; ce sont les attributions de rôles qui sont par compagnie.
 */
final class PermissionCatalog
{
    /** @var array<string, string> */
    public const ACTIONS = [
        'view' => 'Consulter',
        'create' => 'Créer',
        'update' => 'Modifier',
        'delete' => 'Supprimer',
        'validate' => 'Valider',
        'cancel' => 'Annuler',
        'export' => 'Exporter',
        'print' => 'Imprimer',
        'refund' => 'Rembourser',
        'administer' => 'Administrer',
    ];

    /**
     * Ressources : libellé, groupe d'affichage, actions applicables, disponibilité.
     * « available » = le module correspondant est développé ; les autres permissions
     * sont préparées pour les loops suivantes et ne donnent accès à aucun écran.
     *
     * @var array<string, array{label: string, group: string, actions: list<string>, available: bool}>
     */
    public const RESOURCES = [
        'company' => ['label' => 'Compagnie', 'group' => 'Administration', 'actions' => ['view', 'update', 'administer'], 'available' => true],
        'members' => ['label' => 'Collaborateurs', 'group' => 'Administration', 'actions' => ['view', 'create', 'update', 'delete', 'export'], 'available' => true],
        'roles' => ['label' => 'Rôles et permissions', 'group' => 'Administration', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => true],
        'audit' => ['label' => "Journal d'audit", 'group' => 'Administration', 'actions' => ['view', 'export'], 'available' => true],
        'support_access' => ['label' => 'Accès support', 'group' => 'Administration', 'actions' => ['view', 'create', 'delete'], 'available' => true],
        'settings' => ['label' => 'Paramètres', 'group' => 'Administration', 'actions' => ['view', 'update'], 'available' => false],
        'subscription' => ['label' => 'Abonnement', 'group' => 'Administration', 'actions' => ['view', 'administer'], 'available' => false],
        'agencies' => ['label' => 'Agences', 'group' => 'Réseau', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => false],
        'stations' => ['label' => 'Gares', 'group' => 'Réseau', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => false],
        'routes' => ['label' => 'Lignes', 'group' => 'Réseau', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => false],
        'trips' => ['label' => 'Voyages', 'group' => 'Exploitation', 'actions' => ['view', 'create', 'update', 'validate', 'cancel'], 'available' => false],
        'boarding' => ['label' => 'Embarquement', 'group' => 'Exploitation', 'actions' => ['view', 'validate'], 'available' => false],
        'tickets' => ['label' => 'Billets', 'group' => 'Ventes', 'actions' => ['view', 'create', 'cancel', 'refund', 'print', 'export'], 'available' => false],
        'parcels' => ['label' => 'Colis', 'group' => 'Ventes', 'actions' => ['view', 'create', 'update', 'validate', 'cancel', 'print', 'export'], 'available' => false],
        'cash' => ['label' => 'Caisse', 'group' => 'Finances', 'actions' => ['view', 'create', 'validate', 'refund', 'print', 'export'], 'available' => false],
        'accounting' => ['label' => 'Comptabilité', 'group' => 'Finances', 'actions' => ['view', 'create', 'validate', 'export'], 'available' => false],
        'fleet' => ['label' => 'Véhicules', 'group' => 'Parc', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => false],
        'maintenance' => ['label' => 'Maintenance', 'group' => 'Parc', 'actions' => ['view', 'create', 'update', 'validate'], 'available' => false],
        'hr' => ['label' => 'Ressources humaines', 'group' => 'Personnel', 'actions' => ['view', 'create', 'update', 'delete'], 'available' => false],
        'reports' => ['label' => 'Rapports et statistiques', 'group' => 'Pilotage', 'actions' => ['view', 'export', 'print'], 'available' => false],
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];
        foreach (self::RESOURCES as $resource => $definition) {
            foreach ($definition['actions'] as $action) {
                $names[] = "{$resource}.{$action}";
            }
        }

        return $names;
    }

    public static function exists(string $permission): bool
    {
        return in_array($permission, self::all(), true);
    }

    public static function label(string $permission): string
    {
        [$resource, $action] = explode('.', $permission, 2) + [1 => ''];

        return (self::ACTIONS[$action] ?? $action).' — '.(self::RESOURCES[$resource]['label'] ?? $resource);
    }

    /**
     * Développe des motifs (« * », « tickets.* », « *.view ») en permissions du catalogue.
     *
     * @param  list<string>  $patterns
     * @return list<string>
     */
    public static function expand(array $patterns): array
    {
        $result = [];
        foreach (self::all() as $permission) {
            [$resource, $action] = explode('.', $permission, 2);
            foreach ($patterns as $pattern) {
                $negated = str_starts_with($pattern, '!');
                $p = ltrim($pattern, '!');
                [$pr, $pa] = explode('.', $p, 2) + [1 => '*'];
                if ($p !== '*' && ! (($pr === '*' || $pr === $resource) && ($pa === '*' || $pa === $action))) {
                    continue;
                }
                if ($negated) {
                    unset($result[$permission]);
                } else {
                    $result[$permission] = true;
                }
            }
        }

        return array_keys($result);
    }
}
