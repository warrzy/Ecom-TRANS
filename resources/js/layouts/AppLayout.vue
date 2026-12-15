<script setup lang="ts">
import AppSidebar from '@/components/app/AppSidebar.vue';
import Breadcrumbs, { type Crumb } from '@/components/app/Breadcrumbs.vue';
import CommandPalette from '@/components/app/CommandPalette.vue';
import ContextSelectors from '@/components/app/ContextSelectors.vue';
import CompanySwitcher from '@/components/app/CompanySwitcher.vue';
import ConnectivityStatus from '@/components/app/ConnectivityStatus.vue';
import MobileNav from '@/components/app/MobileNav.vue';
import MobileTabBar from '@/components/app/MobileTabBar.vue';
import NotificationCenter from '@/components/app/NotificationCenter.vue';
import ThemeMenu from '@/components/app/ThemeMenu.vue';
import UserMenu from '@/components/app/UserMenu.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Kbd from '@/components/ui/Kbd.vue';
import { useSidebar } from '@/composables/useSidebar';
import type { DemoContext } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { FlaskConical, Menu, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const props = defineProps<{ title: string; breadcrumbs?: Crumb[] }>();

const page = usePage();
const { openMobile } = useSidebar();
const searchOpen = ref(false);
const demo = computed(() => (page.props as { demo?: DemoContext }).demo);
const crumbs = computed<Crumb[]>(() => props.breadcrumbs ?? [{ title: props.title }]);
const user = computed(() => page.props.auth.user);

// Messages flash du serveur → toasts
watch(
    () => page.props.flash,
    (flash) => {
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <Head :title="title" />
    <a
        href="#contenu"
        class="sr-only z-50 rounded-md bg-primary px-3 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
    >
        Aller au contenu
    </a>
    <div class="flex min-h-dvh">
        <AppSidebar />
        <MobileNav />

        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b bg-background/85 px-4 backdrop-blur supports-[backdrop-filter]:bg-background/70 sm:px-6"
            >
                <Button
                    variant="ghost"
                    size="icon"
                    class="-ml-2 lg:hidden"
                    aria-label="Ouvrir le menu"
                    data-testid="mobile-menu-trigger"
                    @click="openMobile"
                >
                    <Menu aria-hidden="true" />
                </Button>

                <Breadcrumbs :items="crumbs" class="hidden min-w-0 flex-1 sm:block" />
                <p class="min-w-0 flex-1 truncate text-sm font-semibold sm:hidden">{{ title }}</p>

                <button
                    type="button"
                    data-testid="search-trigger"
                    class="hidden h-9 w-64 items-center gap-2 rounded-lg border bg-card px-3 text-sm text-muted-foreground shadow-xs transition-colors hover:bg-muted md:flex"
                    @click="searchOpen = true"
                >
                    <Search class="size-4" aria-hidden="true" />
                    <span class="flex-1 text-left">Rechercher…</span>
                    <Kbd>Ctrl K</Kbd>
                </button>
                <Button variant="ghost" size="icon" class="md:hidden" aria-label="Rechercher" @click="searchOpen = true">
                    <Search aria-hidden="true" />
                </Button>

                <CompanySwitcher />
                <NotificationCenter v-if="demo" />
                <ThemeMenu />
                <UserMenu v-if="user" :user="user" />
                <Link
                    v-else
                    href="/connexion"
                    class="rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    data-testid="login-link"
                >
                    Se connecter
                </Link>
            </header>

            <ConnectivityStatus />
            <div v-if="demo" class="border-b bg-highlight/[0.07]" data-testid="demo-banner">
                <div class="flex flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center md:justify-between">
                    <p class="flex items-center gap-2 text-sm">
                        <FlaskConical class="size-4 shrink-0 text-highlight" aria-hidden="true" />
                        <span>
                            <strong class="font-semibold">Données de démonstration.</strong>
                            <span class="text-muted-foreground"> Compagnies, agences et chiffres sont fictifs.</span>
                        </span>
                    </p>
                    <ContextSelectors :context="demo" />
                </div>
            </div>

            <main id="contenu" class="flex-1 px-4 pt-6 pb-24 sm:px-6 lg:py-8">
                <Alert v-if="page.props.flash.warning" tone="warning" class="mx-auto mb-6 max-w-5xl">{{ page.props.flash.warning }}</Alert>
                <slot />
            </main>

            <footer class="hidden border-t px-4 py-4 text-xs text-muted-foreground sm:px-6 lg:block">
                © {{ new Date().getFullYear() }} ECOM TOUCH — TRANSPRO · Version de développement
            </footer>
        </div>
    </div>

    <MobileTabBar />
    <CommandPalette v-model:open="searchOpen" />
</template>
