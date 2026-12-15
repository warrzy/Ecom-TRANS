<script setup lang="ts">
import EmptyState from '@/components/ui/EmptyState.vue';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Activity } from '@/types';
import { Bus, Package, Ticket } from '@lucide/vue';

defineProps<{ items: Activity[]; timezone: string }>();

const meta = {
    ticket: { icon: Ticket, class: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' },
    departure: { icon: Bus, class: 'bg-sky-500/10 text-sky-600 dark:text-sky-400' },
    parcel: { icon: Package, class: 'bg-orange-500/10 text-orange-600 dark:text-orange-400' },
} as const;
</script>

<template>
    <ol v-if="items.length" class="relative flex flex-col gap-5" data-testid="activity-feed">
        <li v-for="item in items" :key="item.id" class="flex gap-3">
            <span :class="cn('flex size-8 shrink-0 items-center justify-center rounded-full', meta[item.type].class)">
                <component :is="meta[item.type].icon" class="size-4" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="truncate text-sm font-medium">{{ item.title }}</p>
                    <time :datetime="item.at" class="shrink-0 text-xs text-muted-foreground tabular-nums">{{
                        formatDate(item.at, { hour: '2-digit', minute: '2-digit' }, timezone)
                    }}</time>
                </div>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ item.description }}</p>
            </div>
        </li>
    </ol>
    <EmptyState v-else title="Aucune activité pour le moment" description="Les ventes, départs et colis du jour apparaîtront ici." />
</template>
