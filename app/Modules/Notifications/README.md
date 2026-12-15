# Module Notifications

**Statut :** Partiel — e-mails transactionnels développés (LOOP 02) ; SMS, WhatsApp et push en LOOP 20
**Loop de référence :** LOOP 02 (e-mails), LOOP 20 (autres canaux)

SMS, WhatsApp, e-mails et notifications in-app.

## Conventions

- Fournisseur : `NotificationsServiceProvider` (étend `App\Modules\Core\Support\ModuleServiceProvider`), découvert automatiquement.
- `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), `Database/Migrations` chargés automatiquement.
- Contrôleurs légers → `Actions/` (logique métier) → modèles ; validation dans `Http/Requests`, autorisation dans `Policies/`.
- Tout modèle appartenant à une compagnie utilise le trait `App\Modules\Tenancy\Concerns\BelongsToTenant`.

Voir `docs/ARCHITECTURE.md`.
