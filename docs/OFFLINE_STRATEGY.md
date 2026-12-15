# Stratégie hors connexion

Statut LOOP 02 : **architecture définie, file locale développée et testée** (`resources/js/offline/outbox.ts`). Aucun écran métier hors ligne n'est encore ouvert : la vente hors ligne arrivera avec la billetterie (LOOP 09) et la LOOP 24.

## Principes

1. **Contrôlé** : seules des opérations explicitement prévues sont possibles hors ligne, sur des appareils enregistrés (jeton d'appareil, D-036).
2. **Cloisonné par compagnie** : chaque opération porte la compagnie ; la file d'une compagnie n'est jamais synchronisée dans une autre. Changer de compagnie ne mélange pas les files.
3. **Identifiants et idempotence** : identifiant UUID généré sur l'appareil + clé d'idempotence (`Idempotency-Key`) ; une opération rejouée n'est appliquée qu'une fois côté serveur.
4. **Ordre préservé** : synchronisation dans l'ordre d'enregistrement, arrêt à la première erreur réseau, nouvelle tentative avec délai croissant (max 5 min).
5. **Conflits** : `409` (conflit) ou `422` (refus métier) ne sont jamais rejoués automatiquement ; ils sont présentés à l'utilisateur pour décision.
6. **Indicateur** : bandeau de connectivité (PWA.md) et compteur d'opérations en attente (écrans de vente).
7. **Protection des données** : IndexedDB de l'appareil, aucune donnée personnelle superflue ; données de référence limitées au périmètre de l'agent (trajets du jour, grille tarifaire).
8. **Déconnexion** : refusée tant que des opérations ne sont pas synchronisées, sauf confirmation explicite de perte (`Outbox.clear(force)`).

## Vente de billets hors ligne : règle de non double réservation

Une vente **définitive** hors ligne n'est possible que sur un **inventaire de sièges préalablement réservé à l'appareil** :

1. En ligne, l'appareil demande un lot de sièges pour un départ (`seat_allocations` : départ, appareil, sièges, échéance).
2. Le serveur retire ces sièges de la vente en ligne et des autres appareils.
3. Hors ligne, l'appareil ne vend que dans son lot ; la file transporte la vente avec sa clé d'idempotence.
4. À la synchronisation, le serveur vérifie que le siège appartient au lot de l'appareil et n'est pas vendu : sinon `409`.
5. À l'échéance du lot (ou au départ), les sièges non vendus reviennent à l'inventaire général.

Sans lot réservé : seules des **pré-réservations** (non définitives, sans siège garanti) sont possibles hors ligne. Ainsi, aucune double réservation n'est possible.

## Composants

| Composant | Statut |
| --- | --- |
| `Outbox` (file, ordre, idempotence, conflits, nettoyage) + `MemoryOutboxStore` + `IndexedDbOutboxStore` | développé, testé (Vitest) |
| Indicateur de connectivité | développé (PWA) |
| Allocation de sièges par appareil (`seat_allocations`) | planifié (LOOP 09/24) |
| Endpoint de synchronisation idempotent | planifié (LOOP 24) |
| Écran des opérations en conflit | planifié (LOOP 24) |
