# Module Tenancy

**Statut :** Actif (socle livré en LOOP 00)
**Loop de référence :** LOOP 02

Contexte de tenant, isolation stricte des données par compagnie (scope global, cache, fichiers, jobs).

## Conventions

- Fournisseur : `TenancyServiceProvider` (étend `App\Modules\Core\Support\ModuleServiceProvider`), découvert automatiquement.
- `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), `Database/Migrations` chargés automatiquement.
- Contrôleurs légers → `Actions/` (logique métier) → modèles ; validation dans `Http/Requests`, autorisation dans `Policies/`.
- Tout modèle appartenant à une compagnie utilise le trait `App\Modules\Tenancy\Concerns\BelongsToTenant`.

Voir `docs/ARCHITECTURE.md`.
