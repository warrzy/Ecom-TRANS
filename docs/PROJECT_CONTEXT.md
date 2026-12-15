# Contexte du projet

**TRANSPRO** (anciennement ECOM TRANS) est une plateforme SaaS éditée par **ECOM TOUCH** pour les compagnies de transport routier de voyageurs, de colis et de marchandises en Afrique de l'Ouest.

## Marché et périmètre

- Pays de lancement : Burkina Faso, Mali, Niger, Bénin, Togo, Côte d'Ivoire (zone UEMOA, franc CFA **XOF**). Architecture extensible à d'autres pays (`App\Modules\Core\Enums\Country`).
- Langue principale : français. Fuseau initial : `Africa/Ouagadougou` (UTC+0, sans heure d'été).
- Plusieurs compagnies indépendantes partagent l'infrastructure avec une **isolation stricte** de leurs données (chaque compagnie = un tenant).

## Six espaces

1. Super administration ECOM TOUCH (LOOP 03)
2. Administration des compagnies (LOOP 04+)
3. Agences et guichets (LOOP 11, 15)
4. Application chauffeurs et contrôleurs (LOOP 13, 23)
5. Comparateur public et réservation en ligne (LOOP 21)
6. Espace personnel des voyageurs (LOOP 22)

## Contraintes terrain

- Connectivité variable → pages légères, pas de polices externes, mode hors connexion prévu (LOOP 24).
- Usage sur mobile, tablette, ordinateur et écrans tactiles de guichet (cibles ≥ 44 px).
- Paiements majoritairement en espèces et Mobile Money (Orange Money, Moov Money, Wave…).

## Objectif qualité

Produit commercialisable, maintenable, performant, sécurisé, évolutif. Développement par loops (voir `ROADMAP.md`) avec boucles d'autocorrection A (rapide), B (fonctionnelle), C (globale) — voir `TESTING.md`.
