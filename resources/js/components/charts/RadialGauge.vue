<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{ value: number; size?: number; stroke?: number; label: string }>(), { size: 56, stroke: 6 });

const radius = computed(() => (props.size - props.stroke) / 2);
const circumference = computed(() => 2 * Math.PI * radius.value);
const clamped = computed(() => Math.min(100, Math.max(0, props.value)));
const color = computed(() => (clamped.value >= 80 ? 'var(--chart-1)' : clamped.value >= 60 ? 'var(--warning)' : 'var(--destructive)'));
</script>

<template>
    <svg :width="size" :height="size" :viewBox="`0 0 ${size} ${size}`" role="img" :aria-label="`${label} : ${clamped} %`" class="-rotate-90">
        <circle :cx="size / 2" :cy="size / 2" :r="radius" fill="none" stroke="var(--muted)" :stroke-width="stroke" />
        <circle
            :cx="size / 2"
            :cy="size / 2"
            :r="radius"
            fill="none"
            :stroke="color"
            :stroke-width="stroke"
            stroke-linecap="round"
            :stroke-dasharray="circumference"
            :stroke-dashoffset="circumference * (1 - clamped / 100)"
            class="transition-[stroke-dashoffset] duration-700 ease-out"
        />
    </svg>
</template>
