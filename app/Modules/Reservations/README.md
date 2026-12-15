# Module Reservations

**Statut :** Planifié — aucun code pour l'instant
**Loop de référence :** LOOP 10

Réservations, blocages temporaires, disponibilités par tronçon.

## Conventions

- Fournisseur : `ReservationsServiceProvider` (étend `App\Modules\Core\Support\ModuleServiceProvider`), découvert automatiquement.
- `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), `Database/Migrations` chargés automatiquement.
- Contrôleurs légers → `Actions/` (logique métier) → modèles ; validation dans `Http/Requests`, autorisation dans `Policies/`.
- Tout modèle appartenant à une compagnie utilise le trait `App\Modules\Tenancy\Concerns\BelongsToTenant`.

Voir `docs/ARCHITECTURE.md`.
