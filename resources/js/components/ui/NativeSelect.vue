<script setup lang="ts">
import { cn } from '@/lib/utils';
import { ChevronDown } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';

export interface SelectOption {
    value: string;
    label: string;
}

const props = defineProps<{ options: SelectOption[]; label: string; class?: HTMLAttributes['class']; placeholder?: string }>();
const model = defineModel<string>({ default: '' });
</script>

<template>
    <div :class="cn('relative', props.class)">
        <select
            v-model="model"
            :aria-label="label"
            class="h-11 w-full cursor-pointer appearance-none rounded-lg border border-input bg-card py-1 pr-8 pl-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/40 sm:h-10"
        >
            <option v-if="placeholder !== undefined" value="">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
    </div>
</template>
