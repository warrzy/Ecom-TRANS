<script setup lang="ts">
import { useSidebar } from '@/composables/useSidebar';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/vue3';
import { PanelLeftClose, PanelLeftOpen } from '@lucide/vue';
import AppLogo from './AppLogo.vue';
import SidebarNav from './SidebarNav.vue';

const { collapsed, toggleCollapsed } = useSidebar();
</script>

<template>
    <aside
        data-testid="sidebar"
        :data-collapsed="collapsed"
        :class="
            cn(
                'sticky top-0 hidden h-dvh shrink-0 flex-col border-r border-sidebar-border bg-sidebar transition-[width] duration-200 ease-out lg:flex',
                collapsed ? 'w-[76px]' : 'w-64',
            )
        "
    >
        <div :class="cn('flex h-16 items-center border-b border-sidebar-border', collapsed ? 'justify-center px-2' : 'px-5')">
            <Link href="/" class="rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-sidebar-primary">
                <AppLogo :compact="collapsed" inverted />
                <span class="sr-only"> — accueil</span></Link
            >
        </div>

        <div :class="cn('flex-1 overflow-y-auto py-6', collapsed ? 'px-3' : 'px-3')">
            <SidebarNav :collapsed="collapsed" />
        </div>

        <div class="border-t border-sidebar-border p-3">
            <button
                type="button"
                data-testid="sidebar-toggle"
                :aria-label="collapsed ? 'Déplier la barre latérale' : 'Replier la barre latérale'"
                :aria-expanded="!collapsed"
                :class="
                    cn(
                        'touch-target flex w-full items-center gap-3 rounded-lg px-3 text-sm text-sidebar-foreground transition-colors outline-none hover:bg-sidebar-accent/60 focus-visible:ring-2 focus-visible:ring-sidebar-primary',
                        collapsed && 'justify-center px-0',
                    )
                "
                @click="toggleCollapsed"
            >
                <component :is="collapsed ? PanelLeftOpen : PanelLeftClose" class="size-[18px]" aria-hidden="true" />
                <span v-if="!collapsed">Replier</span>
            </button>
        </div>
    </aside>
</template>
