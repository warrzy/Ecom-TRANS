# Intégration des équipements

Statut LOOP 02 : **adaptateurs indépendants du métier et simulateurs développés et testés** (`resources/js/hardware`). Aucun équipement réel n'est présenté comme connecté ; les transports natifs sont planifiés.

| Équipement | Abstraction | Transports prévus | Statut |
| --- | --- | --- | --- |
| Imprimante thermique 58 mm (32 col.) / 80 mm (48 col.) | `ReceiptPrinter` + encodeur `EscPosBuilder` (alignement, gras, double taille, colonnes libellé/montant, QR natif `GS ( k`, coupe, avance) | Bluetooth (Capacitor), USB (WebUSB / plugin Android), réseau (TCP 9100 via passerelle) | encodeur + simulateur développés |
| Tiroir-caisse | impulsion ESC/POS `ESC p` via l'imprimante | idem imprimante | développé |
| Lecteur QR / codes-barres « douchette » | `KeyboardWedgeScanner` (distingue une rafale de lecture d'une frappe humaine) | clavier HID (USB/Bluetooth) | développé |
| Lecture QR par caméra | `BarcodeScanner` | plugin Capacitor (ML Kit) | planifié |
| TPE (paiement carte) | `PaymentTerminal` (montant entier XOF, référence) | SDK constructeur (Android) | interface définie |
| Caisse Android | Capacitor (Android) en mode kiosque | — | planifié |
| Terminal Windows | PWA installée + service local d'impression | — | planifié |

## Choix

- Les écrans métiers ne connaissent que les interfaces ; le transport est choisi par la configuration de l'appareil.
- Encodage CP858 (`ESC t 19`) pour les caractères français et le symbole €.
- Montants en entiers XOF formatés « 7 500 FCFA ».
- Les simulateurs (`SimulatedPrinter`, `SimulatedScanner`) servent aux démonstrations et aux tests ; ils sont toujours étiquetés comme tels dans l'interface.

## Besoins natifs identifiés

Permissions Bluetooth (Android 12+ : `BLUETOOTH_CONNECT`, `BLUETOOTH_SCAN`), accès USB (filtre de périphérique), caméra, mode kiosque (Device Owner), maintien de l'écran allumé, impression en arrière-plan avec file locale en cas de coupure de l'imprimante.
