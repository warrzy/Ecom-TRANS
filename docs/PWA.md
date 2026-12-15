# Application web progressive (PWA)

Statut LOOP 02 : **socle développé et testé**.

| Élément | Implémentation | Preuve |
| --- | --- | --- |
| Manifeste | `public/manifest.webmanifest` (TRANSPRO, `standalone`, `start_url=/espace?source=pwa`, icônes 192/512, maskable, SVG) | test Pest `PwaTest` |
| Icônes | `public/icons/*` générées depuis le logo SVG, `apple-touch-icon` | idem |
| Service worker | `/sw.js` (route Laravel, versionné sur le build Vite, jamais mis en cache HTTP, `Service-Worker-Allowed: /`) | Pest + E2E `pwa.spec.ts` |
| Écran hors ligne | `/hors-ligne`, page autonome sans donnée utilisateur, préchargée | E2E (réseau coupé) |
| Mises à jour | détection d'une nouvelle version, bandeau « Mettre à jour » ; rechargement uniquement à la demande (jamais pendant une vente) ; vérification horaire pour les terminaux restés ouverts | code `lib/pwa.ts` |
| Connectivité | bandeau « Hors connexion » (`useOnline`) dans tous les layouts | E2E |
| Cache sécurisé | uniquement les ressources **publiques** : fichiers de build versionnés, logos, icônes, page hors ligne. Navigations, pages Inertia et API : réseau uniquement | E2E (inspection des caches) |
| CSP | `worker-src 'self'`, `manifest-src 'self'` | Pest |

Le service worker n'est enregistré que sur un build de production (jamais avec le serveur Vite). Le mode hors ligne **métier** (ventes, colis) relève de OFFLINE_STRATEGY.md.
