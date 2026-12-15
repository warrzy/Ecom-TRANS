<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import { formatDelta } from '@/lib/format';
import { cn } from '@/lib/utils';
import { TrendingDown, TrendingUp } from '@lucide/vue';
import type { Component } from 'vue';

const props = defineProps<{
    label: string;
    value: string;
    icon: Component;
    hint?: string;
    delta?: number;
    tone?: 'emerald' | 'orange' | 'sky' | 'violet' | 'slate';
}>();

const tones = {
    emerald: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
    orange: 'bg-orange-500/10 text-orange-600 dark:text-orange-400',
    sky: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
    violet: 'bg-violet-500/10 text-violet-600 dark:text-violet-400',
    slate: 'bg-slate-500/10 text-slate-600 dark:text-slate-300',
} as const;
</script>

<template>
    <Card class="gap-0 p-4 transition-shadow hover:shadow-md sm:p-5" data-testid="kpi-card">
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs text-muted-foreground sm:text-sm">{{ label }}</p>
            <span :class="cn('flex size-9 shrink-0 items-center justify-center rounded-lg max-sm:size-8', tones[props.tone ?? 'emerald'])">
                <component :is="icon" class="size-[18px]" aria-hidden="true" />
            </span>
        </div>
        <div class="mt-2 flex items-center gap-3">
            <slot name="visual" />
            <p class="text-xl font-bold tracking-tight tabular-nums sm:text-2xl" data-testid="kpi-value">{{ value }}</p>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            <span
                v-if="delta !== undefined"
                :class="
                    cn(
                        'inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 font-medium',
                        delta >= 0 ? 'bg-success/10 text-emerald-800 dark:text-success' : 'bg-destructive/10 text-red-800 dark:text-destructive',
                    )
                "
            >
                <component :is="delta >= 0 ? TrendingUp : TrendingDown" class="size-3" aria-hidden="true" />
                {{ formatDelta(delta) }}
            </span>
            <span v-if="hint" class="text-muted-foreground">{{ hint }}</span>
        </div>
    </Card>
</template>
