<script setup lang="ts">
import { areaPath, nearestIndex, niceMax, project, smoothPath, ticks } from '@/lib/chart';
import { formatCompact } from '@/lib/format';
import { useElementSize } from '@vueuse/core';
import { computed, ref, useId } from 'vue';

const props = withDefaults(
    defineProps<{
        labels: string[];
        values: number[];
        /** Libellé accessible du graphique */
        label: string;
        formatValue?: (value: number) => string;
        formatLabel?: (label: string) => string;
        height?: number;
    }>(),
    { height: 240, formatValue: (v: number) => formatCompact(v), formatLabel: (l: string) => l },
);

const container = ref<HTMLElement | null>(null);
const { width } = useElementSize(container);
const gradientId = useId();
const hover = ref<number | null>(null);

const padding = { top: 12, right: 12, bottom: 28, left: 52 };
const innerWidth = computed(() => Math.max(0, width.value - padding.left - padding.right));
const innerHeight = computed(() => props.height - padding.top - padding.bottom);
const max = computed(() => niceMax(Math.max(...props.values, 0)));
const points = computed(() => project(props.values, innerWidth.value, innerHeight.value, max.value));
const yTicks = computed(() => ticks(max.value, 4));
const labelStep = computed(() => Math.max(1, Math.ceil(props.labels.length / Math.max(1, Math.floor(innerWidth.value / 70)))));

function onMove(event: PointerEvent): void {
    const rect = (event.currentTarget as SVGElement).getBoundingClientRect();
    hover.value = nearestIndex(event.clientX - rect.left - padding.left, innerWidth.value, props.values.length);
}
</script>

<template>
    <div ref="container" class="relative w-full" :style="{ height: `${height}px` }">
        <svg
            v-if="width > 0"
            :width="width"
            :height="height"
            role="img"
            :aria-label="label"
            class="overflow-visible"
            @pointermove="onMove"
            @pointerleave="hover = null"
        >
            <defs>
                <linearGradient :id="gradientId" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="var(--chart-1)" stop-opacity="0.28" />
                    <stop offset="100%" stop-color="var(--chart-1)" stop-opacity="0" />
                </linearGradient>
            </defs>
            <g :transform="`translate(${padding.left},${padding.top})`">
                <g v-for="tick in yTicks" :key="tick">
                    <line
                        :x1="0"
                        :x2="innerWidth"
                        :y1="innerHeight - (tick / max) * innerHeight"
                        :y2="innerHeight - (tick / max) * innerHeight"
                        stroke="var(--border)"
                        stroke-dasharray="3 4"
                    />
                    <text
                        :x="-10"
                        :y="innerHeight - (tick / max) * innerHeight"
                        dy="0.32em"
                        text-anchor="end"
                        class="fill-muted-foreground text-[11px] tabular-nums"
                    >
                        {{ formatValue(tick) }}
                    </text>
                </g>
                <path :d="areaPath(points, innerHeight)" :fill="`url(#${gradientId})`" />
                <path :d="smoothPath(points)" fill="none" stroke="var(--chart-1)" stroke-width="2.25" stroke-linecap="round" />
                <template v-for="(labelText, i) in labels" :key="labelText">
                    <text
                        v-if="i % labelStep === 0 || i === labels.length - 1"
                        :x="points[i]?.x ?? 0"
                        :y="innerHeight + 20"
                        text-anchor="middle"
                        class="fill-muted-foreground text-[11px]"
                    >
                        {{ formatLabel(labelText) }}
                    </text>
                </template>
                <g v-if="hover !== null && points[hover]">
                    <line
                        :x1="points[hover]!.x"
                        :x2="points[hover]!.x"
                        :y1="0"
                        :y2="innerHeight"
                        stroke="var(--muted-foreground)"
                        stroke-opacity="0.35"
                    />
                    <circle :cx="points[hover]!.x" :cy="points[hover]!.y" r="4.5" fill="var(--card)" stroke="var(--chart-1)" stroke-width="2.5" />
                </g>
            </g>
        </svg>
        <div
            v-if="hover !== null && points[hover]"
            class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border bg-popover px-3 py-2 text-xs shadow-lg"
            :style="{ left: `${points[hover]!.x + padding.left}px`, top: `${points[hover]!.y + padding.top - 10}px` }"
        >
            <p class="text-muted-foreground">{{ formatLabel(labels[hover] ?? '') }}</p>
            <p class="font-semibold tabular-nums">{{ formatValue(values[hover] ?? 0) }}</p>
        </div>
        <!-- Alternative textuelle pour les lecteurs d'écran -->
        <table class="sr-only">
            <caption>
                {{
                    label
                }}
            </caption>
            <tbody>
                <tr v-for="(labelText, i) in labels" :key="labelText">
                    <th scope="row">{{ formatLabel(labelText) }}</th>
                    <td>{{ formatValue(values[i] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
