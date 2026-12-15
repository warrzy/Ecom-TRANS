# Design system

Jetons définis dans `resources/css/app.css` (variables CSS + `@theme inline` Tailwind 4), compatibles avec les conventions shadcn-vue (`components.json`).

## Couleurs de marque

| Rôle                      | Clair   | Sombre  | Usage                                            |
| ------------------------- | ------- | ------- | ------------------------------------------------ |
| Bleu nuit `--brand-night` | #0F172A | —       | Sidebar, en-tête public, texte principal         |
| Vert émeraude `--primary` | #047857 (marque : #059669 / #10B981) | #10B981 | Actions principales, succès ; #047857 garantit 5,5:1 avec le blanc (D-026) |
| Orange `--highlight`      | #F97316 (texte #0F172A) | #FB923C | Accents, mode démo, notifications ; texte sombre sur orange |
| Fond `--background`       | #F8FAFC | #0B1120 | Fond d'application                               |
| Blanc `--card`            | #FFFFFF | #111A2E | Cartes, popovers                                 |

Sémantiques : `--success`, `--warning`, `--info`, `--destructive`, `--muted`, `--border`, `--ring`. Graphiques : `--chart-1` … `--chart-5`.

## Identité TRANSPRO (LOOP 02)

- Nom, signature (« par ECOM TOUCH »), couleurs et fichiers : `config/brand.php`, partagé à l'interface (`useBrand()`), aux e-mails et au manifeste. Ne jamais écrire le nom en dur.
- Logo original (`public/brand/`) : icône (route en T émeraude, voie centrale, point d'arrivée orange), logo horizontal clair et sombre, version compacte, icône claire, favicon, icône masquable PWA ; `BrandMark.vue` et `AppLogo.vue` dans l'interface.
- Animations discrètes (carte du réseau) désactivées si l'utilisateur préfère réduire les animations.
- Accessibilité contrôlée automatiquement (axe-core, WCAG 2.1 AA, thèmes clair et sombre) ; cibles tactiles de 44 px sur mobile.
- Mobile : barre d'onglets, tableaux convertis en cartes, dialogues en feuille ancrée en bas.

## Typographie

Pile système (Inter si installée) — aucune police chargée depuis le réseau. Chiffres tabulaires (`tabular-nums`) pour les montants et indicateurs.

## Composants (`resources/js/components`)

- **ui/** : Button (variants default, highlight, destructive, outline, secondary, ghost, link ; tailles sm/default/lg/icon), Badge, Card (+Header/Title/Description/Content), Input, NativeSelect, Skeleton, EmptyState, ConfirmDialog, Kbd.
- **app/** : AppLogo, AppSidebar, SidebarNav, MobileNav, Breadcrumbs, CommandPalette, NotificationCenter, ThemeMenu, ContextSelectors, NetworkMap.
- **charts/** : AreaChart (survol + alternative tabulaire pour lecteurs d'écran), BarList, RadialGauge.
- **dashboard/** : KpiCard, DeparturesTable (TanStack Table v9 : tri, recherche, filtre, pagination, état vide), ActivityFeed.

## Principes

- Responsive mobile → tablette → bureau → guichet tactile (cibles `touch-target` ≥ 44 px).
- Accessibilité : lien d'évitement, `aria-current`, `aria-sort`, rôles `status`/`progressbar`, focus visible, `prefers-reduced-motion` respecté.
- Mode sombre : clair / sombre / système, persistant, appliqué avant le premier rendu (pas de flash).
- États : skeletons pour les données différées, états vides explicites, toasts (vue-sonner), confirmations (AlertDialog).
- Honnêteté : aucun bouton inutile ni navigation fictive ; les fonctionnalités à venir sont présentées comme « Prévu · LOOP xx ».
