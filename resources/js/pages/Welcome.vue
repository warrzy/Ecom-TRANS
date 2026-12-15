<script setup lang="ts">
import AppLogo from '@/components/app/AppLogo.vue';
import NetworkMap from '@/components/app/NetworkMap.vue';
import ThemeMenu from '@/components/app/ThemeMenu.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import type { Country } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Building2, Bus, Globe2, LayoutDashboard, Search, ShieldCheck, Smartphone, UserRound, Users } from '@lucide/vue';

defineProps<{ countries: Country[] }>();
const page = usePage();

const spaces = [
    {
        icon: ShieldCheck,
        title: 'Super administration',
        text: 'Pilotage de la plateforme par ECOM TOUCH : compagnies, abonnements, supervision.',
        loop: '03',
    },
    {
        icon: Building2,
        title: 'Administration des compagnies',
        text: 'Paramétrage, lignes, tarifs, flotte, personnel et indicateurs de chaque compagnie.',
        loop: '04',
    },
    {
        icon: Users,
        title: 'Agences et guichets',
        text: 'Vente de billets, colis, caisse et embarquement, y compris sur écran tactile.',
        status: 'soon',
    },
    { icon: Bus, title: 'Chauffeurs et contrôleurs', text: 'Feuille de route, contrôle des billets et suivi du voyage sur mobile.', status: 'soon' },
    { icon: Search, title: 'Comparateur public', text: 'Recherche et réservation en ligne de trajets entre compagnies.', status: 'soon' },
    { icon: UserRound, title: 'Espace voyageur', text: 'Billets, historique, colis et fidélité en un seul endroit.', status: 'soon' },
];

const pillars = [
    {
        icon: ShieldCheck,
        title: 'Isolation stricte des données',
        text: 'Chaque compagnie est un tenant isolé : requêtes, fichiers, cache et tâches.',
    },
    { icon: Smartphone, title: 'Pensé pour le terrain', text: 'Interfaces mobiles, tablettes et guichets tactiles ; mode hors connexion prévu.' },
    { icon: Globe2, title: 'Régional par conception', text: 'Français, franc CFA (XOF), fuseaux horaires et indicatifs par pays.' },
];
</script>

<template>
    <Head title="Gestion des compagnies de transport routier" />
    <div class="min-h-dvh bg-background">
        <header class="bg-night text-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/"><AppLogo inverted /><span class="sr-only"> — accueil</span></Link>
                <nav aria-label="Navigation publique" class="flex items-center gap-1 sm:gap-2">
                    <Link
                        href="/feuille-de-route"
                        class="hidden rounded-lg px-3 py-2 text-sm text-slate-300 transition-colors hover:bg-white/10 hover:text-white sm:inline-flex"
                    >
                        Feuille de route
                    </Link>
                    <div class="text-slate-200 [&_button:hover]:bg-white/10 [&_button:hover]:text-white"><ThemeMenu /></div>
                    <Link
                        :href="page.props.auth.user ? '/espace' : '/connexion'"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-white/10"
                        data-testid="header-login"
                    >
                        {{ page.props.auth.user ? 'Mon espace' : 'Se connecter' }}
                    </Link>
                    <Button v-if="page.props.app.demo" as-child size="sm" class="ml-1">
                        <Link href="/demo" data-testid="cta-dashboard-header">
                            <LayoutDashboard aria-hidden="true" />
                            <span class="hidden sm:inline">Dashboard démo</span>
                            <span class="sm:hidden">Démo</span>
                        </Link>
                    </Button>
                </nav>
            </div>

            <section
                class="mx-auto grid max-w-6xl items-center gap-10 px-4 pt-10 pb-16 sm:px-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:pt-16 lg:pb-24"
            >
                <div>
                    <Badge class="border-emerald-400/30 bg-emerald-400/10 text-emerald-300">Version de développement</Badge>
                    <h1 class="mt-5 text-4xl leading-[1.1] font-bold tracking-tight text-balance sm:text-5xl">
                        Le système de gestion des compagnies de <span class="text-emerald-400">transport routier</span> d'Afrique de l'Ouest.
                    </h1>
                    <p class="mt-5 max-w-xl text-base text-pretty text-slate-300 sm:text-lg">
                        Voyageurs, colis et marchandises : TRANSPRO réunit billetterie, guichets, flotte, caisse et pilotage sur une plateforme SaaS
                        multi-compagnies.
                    </p>
                    <div class="mt-8 flex flex-col flex-wrap gap-3 sm:flex-row">
                        <Button v-if="page.props.app.demo" as-child size="lg" variant="highlight">
                            <Link href="/demo" data-testid="cta-dashboard">
                                Explorer le dashboard de démonstration
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button as-child size="lg" variant="outline" class="border-white/20 bg-transparent text-white hover:bg-white/10">
                            <Link href="/feuille-de-route">Voir la feuille de route</Link>
                        </Button>
                    </div>
                </div>
                <div class="relative rounded-2xl border border-white/10 bg-gradient-to-br from-white/[0.06] to-transparent p-4 sm:p-6">
                    <p class="mb-2 text-xs font-medium tracking-wider text-slate-400 uppercase">Réseau de démonstration</p>
                    <NetworkMap />
                </div>
            </section>
        </header>

        <main>
            <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6" aria-labelledby="spaces-title">
                <h2 id="spaces-title" class="text-2xl font-bold tracking-tight sm:text-3xl">Six espaces, une plateforme</h2>
                <p class="mt-2 max-w-2xl text-muted-foreground">Chaque espace est livré par étapes ; la feuille de route détaille l'avancement.</p>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="space in spaces" :key="space.title" class="rounded-xl border bg-card p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <component :is="space.icon" class="size-5" aria-hidden="true" />
                            </span>
                            <Badge :variant="space.status === 'available' ? 'default' : 'secondary'">{{
                                space.status === 'available' ? 'Disponible' : space.status === 'partial' ? 'En partie disponible' : 'Bientôt'
                            }}</Badge>
                        </div>
                        <h3 class="mt-4 font-semibold">{{ space.title }}</h3>
                        <p class="mt-1.5 text-sm text-muted-foreground">{{ space.text }}</p>
                    </li>
                </ul>
            </section>

            <section class="border-y bg-card" aria-labelledby="pillars-title">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                    <h2 id="pillars-title" class="sr-only">Principes de conception</h2>
                    <ul class="grid gap-8 md:grid-cols-3">
                        <li v-for="pillar in pillars" :key="pillar.title" class="flex gap-4">
                            <component :is="pillar.icon" class="mt-0.5 size-6 shrink-0 text-highlight" aria-hidden="true" />
                            <div>
                                <h3 class="font-semibold">{{ pillar.title }}</h3>
                                <p class="mt-1 text-sm text-muted-foreground">{{ pillar.text }}</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6" aria-labelledby="countries-title">
                <h2 id="countries-title" class="text-2xl font-bold tracking-tight">Pays ciblés au lancement</h2>
                <ul class="mt-6 flex flex-wrap gap-2" data-testid="countries">
                    <li
                        v-for="country in countries"
                        :key="country.code"
                        class="flex items-center gap-2 rounded-full border bg-card px-4 py-2 text-sm shadow-xs"
                    >
                        <span class="font-medium">{{ country.label }}</span>
                        <span class="text-xs text-muted-foreground">{{ country.dial_code }} · {{ country.currency }}</span>
                    </li>
                </ul>
            </section>
        </main>

        <footer class="border-t">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-muted-foreground sm:flex-row sm:justify-between sm:px-6">
                <p>© {{ new Date().getFullYear() }} ECOM TOUCH — TRANSPRO</p>
                <p>Version de développement. Aucune donnée réelle n'est traitée à ce stade.</p>
            </div>
        </footer>
    </div>
</template>
