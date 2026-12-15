# Module Audit

**Statut :** Actif — journal d'audit append-only, assaini et isolé par compagnie (LOOP 02)
**Loop de référence :** LOOP 28

Journal d'audit des actions sensibles.

## Conventions

- Fournisseur : `AuditServiceProvider` (étend `App\Modules\Core\Support\ModuleServiceProvider`), découvert automatiquement.
- `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), `Database/Migrations` chargés automatiquement.
- Contrôleurs légers → `Actions/` (logique métier) → modèles ; validation dans `Http/Requests`, autorisation dans `Policies/`.
- Tout modèle appartenant à une compagnie utilise le trait `App\Modules\Tenancy\Concerns\BelongsToTenant`.

Voir `docs/ARCHITECTURE.md`.
