<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';

export interface Crumb {
    title: string;
    href?: string;
}

defineProps<{ items: Crumb[] }>();
</script>

<template>
    <nav aria-label="Fil d'Ariane" class="min-w-0">
        <ol class="flex min-w-0 items-center gap-1.5 text-sm">
            <li v-for="(item, index) in items" :key="item.title" class="flex min-w-0 items-center gap-1.5">
                <ChevronRight v-if="index > 0" class="size-3.5 shrink-0 text-muted-foreground/60" aria-hidden="true" />
                <Link
                    v-if="item.href && index < items.length - 1"
                    :href="item.href"
                    class="truncate text-muted-foreground transition-colors hover:text-foreground"
                >
                    {{ item.title }}
                </Link>
                <span v-else class="truncate font-medium" :aria-current="index === items.length - 1 ? 'page' : undefined">{{ item.title }}</span>
            </li>
        </ol>
    </nav>
</template>
