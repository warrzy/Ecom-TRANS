# Sécurité

## En place (LOOP 00)

- **Isolation multi-tenant** sécurisée par défaut (`TenantScope`), refus des créations/transferts inter-tenant, mode landlord explicite.
- **En-têtes HTTP** (`Core\Http\Middleware\SecurityHeaders`) : `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, HSTS sur HTTPS. Nginx masque sa version et `X-Powered-By`.
- **Sessions** Redis chiffrées (`SESSION_ENCRYPT=true`), cookie sécurisé à activer en production (`SESSION_SECURE_COOKIE=true`).
- **API** : `/api/v1/health` limité (60/min), ne divulgue aucune configuration ; erreurs API en JSON.
- **Mode strict Eloquent** hors production (lazy loading, attributs inconnus).
- **Mode démo** impossible en production (forcé dans `config/ecomtrans.php`).
- **Secrets** : `.env` ignoré par Git ; `.env.example` sans valeur sensible ; `DB_PASSWORD` obligatoire dans Docker Compose.
- **Chaîne d'approvisionnement** : `composer.lock` et `package-lock.json` versionnés ; sources de paquets officielles uniquement ; vérification TLS jamais désactivée.

## À traiter dans les loops suivantes

- LOOP 01 : authentification, 2FA, limitation de débit, verrouillage, journal des connexions.
- LOOP 02 : autorisation (policies, Spatie teams), résolution du tenant, isolation des jobs/notifications/exports.
- Content-Security-Policy (avec nonce Vite) : à introduire avec l'authentification.
- LOOP 28 : audit OWASP ASVS, dépendances (`composer audit`, `npm audit`), tests d'intrusion.

## Signalement

Toute vulnérabilité est signalée en privé à ECOM TOUCH ; ne pas ouvrir d'issue publique.
