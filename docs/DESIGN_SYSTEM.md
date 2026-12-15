# Design system

Jetons définis dans `resources/css/app.css` (variables CSS + `@theme inline` Tailwind 4), compatibles avec les conventions shadcn-vue (`components.json`).

## Couleurs de marque

| Rôle                      | Clair   | Sombre  | Usage                                            |
| ------------------------- | ------- | ------- | ------------------------------------------------ |
| Bleu nuit `--brand-night` | #0F172A | —       | Sidebar, en-tête public, texte principal         |
| Vert émeraude `--primary` | #059669 | #10B981 | Actions principales, succès, graphique principal |
| Orange `--highlight`      | #F97316 | #FB923C | Accents, mode démo, notifications                |
| Fond `--background`       | #F8FAFC | #0B1120 | Fond d'application                               |
| Blanc `--card`            | #FFFFFF | #111A2E | Cartes, popovers                                 |

Sémantiques : `--success`, `--warning`, `--info`, `--destructive`, `--muted`, `--border`, `--ring`. Graphiques : `--chart-1` … `--chart-5`.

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
