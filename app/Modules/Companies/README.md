# Module Companies

**Statut :** Actif (socle livré en LOOP 00)
**Loop de référence :** LOOP 04

Compagnies de transport (tenants) : identité, pays, devise, fuseau, statut.

## Conventions

- Fournisseur : `CompaniesServiceProvider` (étend `App\Modules\Core\Support\ModuleServiceProvider`), découvert automatiquement.
- `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), `Database/Migrations` chargés automatiquement.
- Contrôleurs légers → `Actions/` (logique métier) → modèles ; validation dans `Http/Requests`, autorisation dans `Policies/`.
- Tout modèle appartenant à une compagnie utilise le trait `App\Modules\Tenancy\Concerns\BelongsToTenant`.

Voir `docs/ARCHITECTURE.md`.
