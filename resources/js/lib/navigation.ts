import {
    Building,
    Building2,
    FileClock,
    Gauge,
    House,
    Inbox,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    LifeBuoy,
    Mail,
    Map,
    MonitorSmartphone,
    ScrollText,
    ShieldCheck,
    UserRound,
    Users,
} from '@lucide/vue';
import type { Component } from 'vue';

export interface NavItem {
    title: string;
    href: string;
    icon: Component;
    /** Visible uniquement lorsque le mode démo est actif côté serveur. */
    demoOnly?: boolean;
    /** Visible uniquement pour un utilisateur connecté. */
    authOnly?: boolean;
    /** Permission requise (compagnie active, ou « platform.* » pour ECOM TOUCH). */
    permission?: string;
    /** Actif uniquement sur l'URL exacte (pages d'accueil d'un espace). */
    exact?: boolean;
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
        label: 'Ma compagnie',
        items: [
            {
                title: 'Tableau de bord',
                href: '/app',
                icon: Gauge,
                permission: 'company.view',
                exact: true,
                description: 'Vue d’ensemble de la compagnie active',
            },
            {
                title: 'Collaborateurs',
                href: '/app/collaborateurs',
                icon: Users,
                permission: 'members.view',
                description: 'Équipe, rôles et statuts',
            },
            { title: 'Invitations', href: '/app/invitations', icon: Mail, permission: 'members.view', description: 'Inviter, relancer, annuler' },
            { title: 'Rôles et permissions', href: '/app/roles', icon: KeyRound, permission: 'roles.view', description: 'Matrice des droits' },
            {
                title: 'Journal d’audit',
                href: '/app/journal',
                icon: ScrollText,
                permission: 'audit.view',
                description: 'Historique des actions sensibles',
            },
            {
                title: 'Accès support',
                href: '/app/acces-support',
                icon: LifeBuoy,
                permission: 'support_access.view',
                description: 'Accès temporaires ECOM TOUCH',
            },
        ],
    },
    {
        label: 'Administration ECOM TOUCH',
        items: [
            {
                title: 'Plateforme',
                href: '/super-admin',
                icon: Building,
                permission: 'platform.any',
                exact: true,
                description: 'Indicateurs de la plateforme',
            },
            {
                title: 'Compagnies',
                href: '/super-admin/compagnies',
                icon: Building2,
                permission: 'platform.companies.view',
                description: 'Compagnies clientes',
            },
            {
                title: 'Demandes d’inscription',
                href: '/super-admin/demandes',
                icon: Inbox,
                permission: 'platform.applications.view',
                description: 'Compagnies en attente',
            },
            {
                title: 'E-mails',
                href: '/super-admin/e-mails',
                icon: Mail,
                permission: 'platform.mail.administer',
                description: 'Serveur SMTP, test et journal des envois',
            },
            {
                title: 'Journal plateforme',
                href: '/super-admin/journal',
                icon: FileClock,
                permission: 'platform.audit.view',
                description: 'Événements de la plateforme',
            },
        ],
    },
    {
        label: 'Mon espace',
        items: [
            { title: 'Vue d’ensemble', href: '/espace', icon: LayoutGrid, authOnly: true, description: 'État de votre compte' },
            { title: 'Profil', href: '/compte/profil', icon: UserRound, authOnly: true, description: 'Informations et préférences' },
            {
                title: 'Sécurité',
                href: '/compte/securite',
                icon: ShieldCheck,
                authOnly: true,
                description: 'Mot de passe et double authentification',
            },
            {
                title: 'Sessions',
                href: '/compte/sessions',
                icon: MonitorSmartphone,
                authOnly: true,
                description: 'Appareils connectés et historique',
            },
        ],
    },
    {
        label: 'Démonstration',
        items: [
            {
                title: 'Tableau de bord démo',
                href: '/demo',
                icon: LayoutDashboard,
                demoOnly: true,
                description: 'Indicateurs fictifs de démonstration',
            },
        ],
    },
    {
        label: 'Plateforme',
        items: [
            { title: 'Accueil', href: '/', icon: House, description: 'Présentation de TRANSPRO' },
            { title: 'Feuille de route', href: '/feuille-de-route', icon: Map, description: 'Avancement des 30 loops' },
        ],
    },
];

/**
 * Navigation réellement accessible : mode démo, connexion et permissions.
 * Sans fonction `can`, aucun élément soumis à permission n'est affiché.
 */
export function visibleNavigation(demo: boolean, authenticated = false, can: (permission: string) => boolean = () => false): NavGroup[] {
    return navigation
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => (!item.demoOnly || demo) && (!item.authOnly || authenticated) && (item.permission === undefined || can(item.permission)),
            ),
        }))
        .filter((group) => group.items.length > 0);
}

export function isActive(href: string, currentUrl: string, exact = false): boolean {
    const path = currentUrl.split('?')[0] ?? '/';
    if (href === '/' || exact) return path === href;
    return path === href || path.startsWith(`${href}/`);
}
