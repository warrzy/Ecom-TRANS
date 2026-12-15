<script setup lang="ts">
export interface BarItem {
    key: string;
    label: string;
    sublabel?: string;
    value: number;
}

const props = withDefaults(defineProps<{ items: BarItem[]; formatValue?: (v: number) => string; color?: string }>(), {
    formatValue: (v: number) => String(v),
    color: 'var(--chart-1)',
});

const max = () => Math.max(...props.items.map((i) => i.value), 1);
</script>

<template>
    <ul class="flex flex-col gap-4">
        <li v-for="item in items" :key="item.key">
            <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                <span class="min-w-0 truncate">
                    <span class="font-medium">{{ item.label }}</span>
                    <span v-if="item.sublabel" class="ml-1.5 text-xs text-muted-foreground">{{ item.sublabel }}</span>
                </span>
                <span class="shrink-0 font-semibold tabular-nums">{{ formatValue(item.value) }}</span>
            </div>
            <div
                class="h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                :aria-label="item.label"
                :aria-valuenow="item.value"
                :aria-valuemin="0"
                :aria-valuemax="max()"
            >
                <div
                    class="h-full rounded-full transition-[width] duration-700 ease-out"
                    :style="{ width: `${(item.value / max()) * 100}%`, backgroundColor: color }"
                />
            </div>
        </li>
    </ul>
</template>
