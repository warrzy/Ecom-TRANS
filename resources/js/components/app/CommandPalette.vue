<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import Kbd from '@/components/ui/Kbd.vue';
import { useColorScheme } from '@/composables/useColorScheme';
import { useSidebar } from '@/composables/useSidebar';
import { visibleNavigation } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import type { DemoContext } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { Building2, CornerDownLeft, FileText, MoonStar, PanelLeft, Search, SearchX } from '@lucide/vue';
import { onKeyStroke } from '@vueuse/core';
import { DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { computed, nextTick, ref, watch, type Component } from 'vue';

interface Command {
    id: string;
    group: string;
    label: string;
    hint?: string;
    icon: Component;
    keywords: string;
    run: () => void;
}

const { can } = usePermissions();
const open = defineModel<boolean>('open', { default: false });
const page = usePage();
const { toggle: toggleTheme } = useColorScheme();
const { toggleCollapsed } = useSidebar();

const query = ref('');
const activeIndex = ref(0);
const input = ref<HTMLInputElement | null>(null);

const demo = computed(() => (page.props as { demo?: DemoContext }).demo);

const commands = computed<Command[]>(() => {
    const list: Command[] = [];

    for (const group of visibleNavigation(page.props.app.demo, !!page.props.auth.user, can)) {
        for (const item of group.items) {
            list.push({
                id: `nav:${item.href}`,
                group: 'Pages',
                label: item.title,
                hint: item.description,
                icon: item.icon ?? FileText,
                keywords: `${item.title} ${item.description}`,
                run: () => router.visit(item.href),
            });
        }
    }

    if (demo.value) {
        const ctx = demo.value;
        for (const agency of ctx.agencies) {
            list.push({
                id: `agency:${agency.slug}`,
                group: 'Agences (démo)',
                label: agency.name,
                hint: agency.city,
                icon: Building2,
                keywords: `${agency.name} ${agency.city} agence`,
                run: () => router.get('/demo', { company: ctx.filters.company, agency: agency.slug }, { preserveScroll: true }),
            });
        }
    }

    list.push(
        {
            id: 'action:theme',
            group: 'Actions',
            label: 'Basculer le thème clair / sombre',
            icon: MoonStar,
            keywords: 'theme sombre clair dark mode',
            run: toggleTheme,
        },
        {
            id: 'action:sidebar',
            group: 'Actions',
            label: 'Replier / déplier la barre latérale',
            icon: PanelLeft,
            keywords: 'sidebar menu barre latérale',
            run: toggleCollapsed,
        },
    );

    return list;
});

function normalize(value: string): string {
    return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

const results = computed(() => {
    const terms = normalize(query.value).split(/\s+/).filter(Boolean);
    if (terms.length === 0) return commands.value;
    return commands.value.filter((c) => {
        const haystack = normalize(`${c.label} ${c.keywords}`);
        return terms.every((t) => haystack.includes(t));
    });
});

const grouped = computed(() => {
    const groups = new Map<string, { command: Command; index: number }[]>();
    results.value.forEach((command, index) => {
        if (!groups.has(command.group)) groups.set(command.group, []);
        groups.get(command.group)!.push({ command, index });
    });
    return [...groups.entries()];
});

watch(query, () => (activeIndex.value = 0));
watch(open, async (value) => {
    if (value) {
        query.value = '';
        activeIndex.value = 0;
        await nextTick();
        input.value?.focus();
    }
});

onKeyStroke(['k', 'K'], (event) => {
    if (event.metaKey || event.ctrlKey) {
        event.preventDefault();
        open.value = !open.value;
    }
});

function move(delta: number): void {
    const count = results.value.length;
    if (count === 0) return;
    activeIndex.value = (activeIndex.value + delta + count) % count;
    document.getElementById(`cmd-${activeIndex.value}`)?.scrollIntoView({ block: 'nearest' });
}

function execute(command: Command | undefined): void {
    if (!command) return;
    open.value = false;
    command.run();
}
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-night/50 backdrop-blur-[2px] data-[state=open]:animate-in data-[state=open]:fade-in-0" />
            <DialogContent
                data-testid="command-palette"
                class="fixed top-[12vh] left-1/2 z-50 w-[calc(100%-1.5rem)] max-w-xl -translate-x-1/2 overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-2xl data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.enter.prevent="execute(results[activeIndex])"
            >
                <DialogTitle class="sr-only">Recherche globale</DialogTitle>
                <DialogDescription class="sr-only">Rechercher une page, une agence ou une action</DialogDescription>
                <div class="flex items-center gap-3 border-b px-4">
                    <Search class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <input
                        ref="input"
                        v-model="query"
                        type="search"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="command-results"
                        :aria-expanded="true"
                        :aria-activedescendant="results.length ? `cmd-${activeIndex}` : undefined"
                        placeholder="Rechercher une page, une agence, une action…"
                        class="h-12 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                        data-testid="command-input"
                    />
                    <Kbd>Échap</Kbd>
                </div>
                <div id="command-results" role="listbox" class="max-h-[min(60vh,24rem)] overflow-y-auto p-2">
                    <template v-if="results.length">
                        <div v-for="[group, entries] in grouped" :key="group" class="mb-1">
                            <p class="px-2 pt-2 pb-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">{{ group }}</p>
                            <button
                                v-for="{ command, index } in entries"
                                :id="`cmd-${index}`"
                                :key="command.id"
                                type="button"
                                role="option"
                                :aria-selected="index === activeIndex"
                                :class="
                                    cn(
                                        'flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-sm',
                                        index === activeIndex ? 'bg-accent text-accent-foreground' : 'hover:bg-muted',
                                    )
                                "
                                @mousemove="activeIndex = index"
                                @click="execute(command)"
                            >
                                <component :is="command.icon" class="size-4 shrink-0 opacity-70" aria-hidden="true" />
                                <span class="flex-1 truncate">{{ command.label }}</span>
                                <span v-if="command.hint" class="hidden truncate text-xs text-muted-foreground sm:inline">{{ command.hint }}</span>
                                <CornerDownLeft v-if="index === activeIndex" class="size-3.5 opacity-60" aria-hidden="true" />
                            </button>
                        </div>
                    </template>
                    <div v-else class="flex flex-col items-center gap-2 py-10 text-center" data-testid="command-empty">
                        <SearchX class="size-6 text-muted-foreground" aria-hidden="true" />
                        <p class="text-sm">Aucun résultat pour « {{ query }} »</p>
                    </div>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
