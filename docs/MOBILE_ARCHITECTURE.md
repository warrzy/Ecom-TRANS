# Architecture mobile et multi-terminaux

Statut LOOP 02 : **socle préparé** (API, client TypeScript, CORS, jetons par appareil, PWA). Aucune application n'est publiée sur les stores à ce stade.

## Cibles

| Terminal | Approche | Statut |
| --- | --- | --- |
| Navigateur desktop, tablette, mobile | application web (Inertia) responsive | développé |
| PWA installable | même application + manifeste, service worker, écran hors ligne | socle LOOP 02.E |
| Android / iOS (voyageur, chauffeur, contrôleur) | Capacitor + Vue 3 hors Inertia, API v1 | préparé |
| Caisse Android, terminal de guichet tactile | Capacitor (Android) ou PWA plein écran, imprimante via plugin natif | préparé (voir HARDWARE_INTEGRATION.md) |
| Terminal Windows | PWA installée (Edge/Chrome) ; pilote d'impression local | planifié |

## Choix

- **API indépendante du frontend** (`/api/v1`) : le mobile n'utilise jamais Inertia. Authentification par jeton Bearer par appareil ; compagnie par en-tête `X-Company`.
- **Client partagé** : `resources/js/api/client.ts` n'utilise que `fetch` ; il fonctionne dans le navigateur, la PWA et Capacitor (WebView). Les types sont générés depuis le contrat OpenAPI.
- **Composants Vue hors Inertia (évaluation)** : les composants `components/ui/*` et `components/app/*` sans `usePage()` (Button, Input, Badge, Dialog, PhoneInput, OtpInput, MemberAvatar…) sont réutilisables tels quels. Ceux qui lisent `usePage()` (sélecteur de compagnie, navigation, `usePermissions`) devront recevoir leurs données par props ou par un store applicatif dans l'application mobile. Décision : un dossier `resources/js/shared/` sera extrait lors de la création du projet Capacitor, sans duplication.
- **Stockage du jeton** : Capacitor Preferences chiffré / Keychain (iOS) / Keystore (Android). Jamais `localStorage` sur mobile.
- **CORS** : origines `capacitor://localhost` (iOS) et `https://localhost` (Android) autorisées par défaut sur `/api/*` uniquement, sans cookies (`CORS_ALLOWED_ORIGINS`).

## Navigation mobile par métier

La barre d'onglets mobile affiche les trois premières destinations accessibles selon les permissions de la compagnie active, puis « Menu ». Les futures applications métiers (guichet, contrôleur, chauffeur) auront leur propre navigation réduite, calculée de la même façon depuis `GET /company` (`permissions`).

## Besoins natifs identifiés (Capacitor)

Impression thermique Bluetooth/USB (ESC/POS), lecture QR par caméra, scanner matériel (mode clavier), notifications push (FCM/APNs), stockage sécurisé, mode kiosque Android. Détail : HARDWARE_INTEGRATION.md.
