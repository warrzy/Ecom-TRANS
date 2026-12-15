<script setup lang="ts">
import ConnectivityStatus from '@/components/app/ConnectivityStatus.vue';
import AppLogo from '@/components/app/AppLogo.vue';
import NetworkMap from '@/components/app/NetworkMap.vue';
import ThemeMenu from '@/components/app/ThemeMenu.vue';
import Alert from '@/components/ui/Alert.vue';
import { cn } from '@/lib/utils';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(defineProps<{ title: string; description?: string; wide?: boolean }>(), { wide: false });
const page = usePage();
const status = computed(() => page.props.flash.status);
const error = computed(() => page.props.flash.error);
</script>

<template>
    <Head :title="title" />
    <ConnectivityStatus class="fixed inset-x-0 top-0 z-50" />
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-night p-10 text-white lg:flex">
            <Link href="/"><AppLogo inverted /><span class="sr-only"> — accueil</span></Link>
            <div>
                <p class="text-3xl leading-tight font-bold tracking-tight text-balance">Vos lignes, vos guichets, vos voyageurs — au même endroit.</p>
                <p class="mt-3 max-w-md text-sm text-slate-300">
                    La plateforme des compagnies de transport routier d'Afrique de l'Ouest : billetterie, colis, flotte, caisse et pilotage.
                </p>
                <div class="mt-8 max-w-md opacity-90"><NetworkMap /></div>
            </div>
            <p class="flex items-center gap-2 text-xs text-slate-400">
                <ShieldCheck class="size-4 text-emerald-400" aria-hidden="true" />
                Connexion chiffrée · double authentification · isolation stricte des données
            </p>
        </aside>

        <main class="flex flex-col">
            <div class="flex items-center justify-between px-4 py-4 sm:px-8">
                <Link href="/" class="lg:invisible"><AppLogo /><span class="sr-only"> — accueil</span></Link>
                <ThemeMenu />
            </div>
            <div class="flex flex-1 items-start justify-center px-4 pt-4 pb-12 sm:items-center sm:px-8">
                <div :class="cn('w-full', props.wide ? 'max-w-2xl' : 'max-w-md')">
                    <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
                    <p v-if="description" class="mt-1.5 text-sm text-muted-foreground">{{ description }}</p>
                    <Alert v-if="status" tone="info" class="mt-5" data-testid="auth-status">{{ status }}</Alert>
                    <Alert v-if="error" tone="error" class="mt-5">{{ error }}</Alert>
                    <div class="mt-6"><slot /></div>
                    <div v-if="$slots.footer" class="mt-6 text-center text-sm text-muted-foreground"><slot name="footer" /></div>
                </div>
            </div>
        </main>
    </div>
</template>
