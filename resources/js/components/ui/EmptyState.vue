<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Inbox } from '@lucide/vue';
import type { Component, HTMLAttributes } from 'vue';

const props = withDefaults(defineProps<{ title: string; description?: string; icon?: Component; class?: HTMLAttributes['class'] }>(), {
    icon: () => Inbox,
});
</script>

<template>
    <div data-slot="empty-state" role="status" :class="cn('flex flex-col items-center justify-center gap-2 px-6 py-10 text-center', props.class)">
        <div class="mb-1 flex size-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
            <component :is="icon" class="size-5" aria-hidden="true" />
        </div>
        <p class="text-sm font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-xs text-xs text-muted-foreground">{{ description }}</p>
        <div v-if="$slots.default" class="mt-2"><slot /></div>
    </div>
</template>
