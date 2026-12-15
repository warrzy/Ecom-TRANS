<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = withDefaults(defineProps<{ compact?: boolean; inverted?: boolean; class?: HTMLAttributes['class'] }>(), {
    compact: false,
    inverted: false,
});
</script>

<template>
    <span :class="cn('flex items-center gap-2.5', props.class)">
        <span class="relative flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-brand text-white shadow-sm">
            <svg
                viewBox="0 0 24 24"
                class="size-5"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M4 16V7a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v9" />
                <path d="M4 11h16" />
                <path d="M3 16h18v2a1 1 0 0 1-1 1h-1" />
                <path d="M5 19H4a1 1 0 0 1-1-1" />
                <circle cx="7.5" cy="19" r="1.5" />
                <circle cx="16.5" cy="19" r="1.5" />
            </svg>
            <span class="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-orange-brand ring-2 ring-sidebar" />
        </span>
        <span v-if="!compact" class="flex flex-col leading-none">
            <span :class="cn('text-[15px] font-bold tracking-tight', inverted ? 'text-white' : 'text-foreground')">ECOM TRANS</span>
            <span :class="cn('mt-0.5 text-[10px] font-medium tracking-wider uppercase', inverted ? 'text-sidebar-muted' : 'text-muted-foreground')"
                >par ECOM TOUCH</span
            >
        </span>
    </span>
</template>
