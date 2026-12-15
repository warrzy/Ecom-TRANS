import { House, LayoutDashboard, Map } from '@lucide/vue';
import type { Component } from 'vue';

export interface NavItem {
    title: string;
    href: string;
    icon: Component;
    /** Visible uniquement lorsque le mode démo est actif côté serveur. */
    demoOnly?: boolean;
    description: string;
}

export interface NavGroup {
    label: string;
    items: NavItem[];
}

/**
 * Navigation principale. Seules les pages réellement disponibles y figurent :
 * les modules à venir sont présentés sur la feuille de route, pas dans le menu.
 */
export const navigation: NavGroup[] = [
    {
        label: 'Pilotage',
        items: [
            {
                title: 'Tableau de bord',
                href: '/dashboard',
                icon: LayoutDashboard,
                demoOnly: true,
                description: 'Indicateurs du jour (démonstration)',
            },
        ],
    },
    {
        label: 'Plateforme',
        items: [
            { title: 'Accueil', href: '/', icon: House, description: 'Présentation d’ECOM TRANS' },
            { title: 'Feuille de route', href: '/feuille-de-route', icon: Map, description: 'Avancement des 30 loops' },
        ],
    },
];

export function visibleNavigation(demo: boolean): NavGroup[] {
    return navigation
        .map((group) => ({ ...group, items: group.items.filter((item) => !item.demoOnly || demo) }))
        .filter((group) => group.items.length > 0);
}

export function isActive(href: string, currentUrl: string): boolean {
    const path = currentUrl.split('?')[0] ?? '/';
    return href === '/' ? path === '/' : path === href || path.startsWith(`${href}/`);
}
