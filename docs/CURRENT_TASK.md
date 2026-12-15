# Tâche en cours

**Loop :** 00 → préparation de la LOOP 01
**Branche :** `feature/loop-00-initialization`

## Dernier état

LOOP 00 implémentée ; `make verify` vert (lint, types, Larastan 8, Pest 42, Vitest 15, build, Playwright 22).

## Reste à faire pour clore la LOOP 00

1. Publier la branche et ouvrir la PR vers `main` ; vérifier le premier run GitHub Actions (KI-005).
2. Tester `make up` sur une machine disposant de Docker (KI-002).
3. Passer la LOOP 00 à `done` dans `config/ecomtrans.php` et `ROADMAP.md` après fusion.

## Prochaine loop : LOOP 01 — Authentification et sécurité

Point de départ :

- Créer le module `Identity` (provider, modèles, actions) ; déplacer/étendre `App\Models\User` (téléphone, statut, dernier accès).
- Laravel Fortify (ou actions maison) : connexion e-mail/téléphone, réinitialisation, 2FA TOTP, limitation de débit.
- Pages Inertia : connexion, mot de passe oublié, 2FA, profil, sessions.
- Protéger `/dashboard` par l'authentification (le mode démo reste accessible via un compte de démonstration).
- Tests Pest + Playwright des parcours ; CSP avec nonce Vite.
