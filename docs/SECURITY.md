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

## Authentification et sessions (LOOP 01)

- **Connexion** par e-mail ou téléphone (E.164) ; message d'erreur générique et vérification d'un hash factice pour un compte inexistant (anti-énumération, temps constant). Le statut du compte n'est révélé qu'après un mot de passe correct.
- **Limitation** : 5 essais par couple identifiant + IP, 20 par IP et par minute (`throttle:auth`), inscriptions et réinitialisations limitées ; journalisation des verrouillages. Pot de miel anti-robots sur les formulaires publics.
- **Mots de passe** : 10 caractères minimum, majuscule, minuscule, chiffre ; vérification HaveIBeenPwned (k-anonymat) en production ; bcrypt.
- **Double authentification** TOTP (RFC 6238, fenêtre ±30 s, rejeu interdit), secret chiffré en base, QR code ; 8 codes de récupération à usage unique stockés en empreintes HMAC chiffrées ; désactivation et régénération après confirmation du mot de passe ; obligatoire pour `platform_admin` et `company_manager` (configurable).
- **Sessions** : régénération de l'identifiant à la connexion (fixation), suivi par appareil indépendant du pilote (empreinte SHA-256 de l'identifiant), révocation unitaire, des autres appareils ou totale (cookies « se souvenir de moi » et jetons API compris), expiration après inactivité configurable.
- **Comptes** : en attente, actif, suspendu, désactivé ; la suspension révoque immédiatement toutes les sessions et jetons.
- **Réinitialisation** : lien e-mail à usage unique (60 min) ou code SMS à 6 chiffres (10 min, 5 essais, empreinte HMAC) ; toutes les sessions sont fermées après réinitialisation.
- **Invitations** : jeton aléatoire de 48 caractères stocké en SHA-256, expiration (7 jours), révocation, usage unique ; rôle propriétaire jamais attribuable par invitation ; aucun rôle privilégié attribuable par inscription.
- **CSP** : `script-src 'self' 'nonce-…'` (aucun `unsafe-eval`, aucun script inline sans nonce), `object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self'`, `base-uri 'self'` ; `style-src` autorise `unsafe-inline` pour les liaisons `:style` de Vue.
- **XSS** : rendu Vue échappé, aucun `v-html` (le QR code est une image `data:`).
- **Secrets jamais journalisés** : métadonnées d'événements filtrées (`SecurityLog::sanitize`), champs sensibles exclus de la session (`dontFlash`), paramètres `#[SensitiveParameter]`, aucun envoi OTP simulé en production.
- **Surface réduite** : pas de route publique de service des fichiers privés (`filesystems.disks.local.serve = false`).

## À traiter dans les loops suivantes

- LOOP 02 : autorisation (policies, Spatie teams), résolution du tenant, isolation des jobs/notifications/exports.
- LOOP 28 : audit OWASP ASVS, dépendances (`composer audit`, `npm audit`), tests d'intrusion.

## Signalement

Toute vulnérabilité est signalée en privé à ECOM TOUCH ; ne pas ouvrir d'issue publique.
