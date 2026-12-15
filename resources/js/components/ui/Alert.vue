<script setup lang="ts">
import { cn } from '@/lib/utils';
import { CircleAlert, CircleCheck, Info, TriangleAlert } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';

const props = withDefaults(defineProps<{ tone?: 'info' | 'success' | 'warning' | 'error'; class?: HTMLAttributes['class'] }>(), { tone: 'info' });
const styles = {
    info: { icon: Info, cls: 'border-info/30 bg-info/10 text-foreground [&_svg]:text-info' },
    success: { icon: CircleCheck, cls: 'border-success/30 bg-success/10 text-foreground [&_svg]:text-success' },
    warning: { icon: TriangleAlert, cls: 'border-warning/30 bg-warning/10 text-foreground [&_svg]:text-warning' },
    error: { icon: CircleAlert, cls: 'border-destructive/30 bg-destructive/10 text-foreground [&_svg]:text-destructive' },
} as const;
</script>

<template>
    <div
        :role="tone === 'error' ? 'alert' : 'status'"
        :class="cn('flex gap-2.5 rounded-lg border px-3.5 py-3 text-sm', styles[tone].cls, props.class)"
    >
        <component :is="styles[tone].icon" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="min-w-0"><slot /></div>
    </div>
</template>
