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

## Autorisation, multi-tenant et API (LOOP 02)

- **Droits par compagnie** (Spatie teams) ; refus par défaut des routes métier sans compagnie valide ; compagnie demandée par l'API jamais substituée.
- **Garde-fous** : pas d'auto-attribution, délégation bornée aux droits de l'acteur, rôle propriétaire réservé aux propriétaires, dernier propriétaire protégé, rôles système immuables, permissions d'une compagnie inutilisables dans une autre (ROLES_PERMISSIONS.md).
- **2FA obligatoire** aussi pour les fonctions propriétaire, directeur général, administrateur compagnie, responsable financier et tout rôle de plateforme.
- **Plateforme sans accès aux données** des compagnies ; accès support accordé par la compagnie (72 h max, lecture seule, motif, double journal).
- **Journal d'audit** append-only, assaini, isolé par compagnie ; alerte e-mail au collaborateur lors d'un changement de droits sensibles.
- **API** : jetons Sanctum par appareil (empreinte seule en base, expiration 30 jours, révocation unitaire), défi 2FA chiffré à usage unique, verrouillage, codes d'erreur sans détail interne, CORS limité à `/api/*` sans cookies, lien d'invitation jamais renvoyé.
- **Files d'attente** : la compagnie voyage avec chaque job (aucun job exécuté dans la mauvaise compagnie).
- **E-mails** : journal sans contenu, destinataires masqués à l'affichage, identifiants SMTP chiffrés en base, mot de passe jamais réaffiché ni journalisé, aucun envoi réel en test.
- **PWA** : seules les ressources publiques sont mises en cache ; CSP `worker-src 'self'`, `manifest-src 'self'`.
- **Captures automatiques** : QR codes, secrets et codes de récupération 2FA floutés ; pas de trace E2E pour le scénario 2FA.

## À traiter dans les loops suivantes

- LOOP 28 : audit OWASP ASVS, dépendances (`composer audit`, `npm audit`), tests d'intrusion.

## Signalement

Toute vulnérabilité est signalée en privé à ECOM TOUCH ; ne pas ouvrir d'issue publique.
