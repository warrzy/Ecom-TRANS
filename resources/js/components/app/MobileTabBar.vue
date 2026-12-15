<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import { useSidebar } from '@/composables/useSidebar';
import { isActive, visibleNavigation } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { computed } from 'vue';

/**
 * Navigation mobile par onglets : les 3 destinations principales du profil
 * connecté (ou du visiteur) + « Menu » qui ouvre la navigation complète.
 */
const { can } = usePermissions();
const page = usePage();
const { openMobile } = useSidebar();
const tabs = computed(() =>
    visibleNavigation(page.props.app.demo, !!page.props.auth.user, can)
        .flatMap((g) => g.items)
        .slice(0, 3),
);
</script>

<template>
    <nav
        aria-label="Navigation rapide"
        class="fixed inset-x-0 bottom-0 z-30 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur supports-[backdrop-filter]:bg-background/80 lg:hidden"
        data-testid="mobile-tabbar"
    >
        <ul class="grid grid-cols-4">
            <li v-for="tab in tabs" :key="tab.href">
                <Link
                    :href="tab.href"
                    :aria-current="isActive(tab.href, page.url, tab.exact) ? 'page' : undefined"
                    :class="
                        cn(
                            'flex h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium',
                            isActive(tab.href, page.url, tab.exact) ? 'text-primary' : 'text-muted-foreground',
                        )
                    "
                >
                    <component :is="tab.icon" class="size-5" aria-hidden="true" />
                    <span class="max-w-full truncate px-1">{{ tab.title }}</span>
                </Link>
            </li>
            <li>
                <button
                    type="button"
                    class="flex h-16 w-full flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground"
                    data-testid="mobile-tabbar-menu"
                    @click="openMobile"
                >
                    <Menu class="size-5" aria-hidden="true" />
                    Menu
                </button>
            </li>
        </ul>
    </nav>
</template>
