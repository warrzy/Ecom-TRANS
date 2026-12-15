<script setup lang="ts">
/**
 * Carte schématique du réseau (projection équirectangulaire des coordonnées
 * réelles des villes). Animations discrètes : défilement des tracés et
 * véhicules en mouvement ; supprimées si « réduire les animations » est actif.
 */
import { usePreferredReducedMotion } from '@vueuse/core';
import { computed, useId } from 'vue';

interface City {
    name: string;
    lat: number;
    lon: number;
    hub?: boolean;
    label?: 'left' | 'below' | 'above';
}

const cities: City[] = [
    { name: 'Ouagadougou', lat: 12.37, lon: -1.52, hub: true, label: 'above' },
    { name: 'Bobo-Dioulasso', lat: 11.18, lon: -4.29, hub: true },
    { name: 'Koudougou', lat: 12.25, lon: -2.36, label: 'below' },
    { name: 'Banfora', lat: 10.63, lon: -4.76, label: 'left' },
    { name: 'Ouahigouya', lat: 13.58, lon: -2.42, label: 'above' },
    { name: 'Bamako', lat: 12.64, lon: -8.0, label: 'below' },
    { name: 'Niamey', lat: 13.51, lon: 2.11, label: 'above' },
    { name: 'Lomé', lat: 6.13, lon: 1.22, label: 'left' },
    { name: 'Cotonou', lat: 6.37, lon: 2.39, label: 'below' },
    { name: 'Abidjan', lat: 5.36, lon: -4.01, label: 'left' },
];

const countries = [
    { name: 'MALI', lat: 14.1, lon: -6.6 },
    { name: 'BURKINA FASO', lat: 10.1, lon: -1.9 },
    { name: 'NIGER', lat: 12.2, lon: 2.9 },
    { name: "CÔTE D'IVOIRE", lat: 8.0, lon: -6.9 },
    { name: 'TOGO', lat: 8.2, lon: -0.2 },
    { name: 'BÉNIN', lat: 10.0, lon: 2.9 },
];

const links: [string, string, boolean?][] = [
    ['Ouagadougou', 'Bobo-Dioulasso', true],
    ['Ouagadougou', 'Koudougou'],
    ['Ouagadougou', 'Ouahigouya'],
    ['Ouagadougou', 'Niamey', true],
    ['Ouagadougou', 'Lomé'],
    ['Ouagadougou', 'Cotonou', true],
    ['Bobo-Dioulasso', 'Banfora'],
    ['Bobo-Dioulasso', 'Bamako', true],
    ['Banfora', 'Abidjan', true],
    ['Koudougou', 'Bobo-Dioulasso'],
];

const W = 440;
const H = 360;
const bounds = { minLon: -9, maxLon: 3.6, minLat: 4.6, maxLat: 14.6 };
const x = (lon: number) => ((lon - bounds.minLon) / (bounds.maxLon - bounds.minLon)) * W;
const y = (lat: number) => H - ((lat - bounds.minLat) / (bounds.maxLat - bounds.minLat)) * H;
const pos = Object.fromEntries(cities.map((c) => [c.name, { x: x(c.lon), y: y(c.lat) }]));

const uid = useId();
const motion = usePreferredReducedMotion();
const animate = computed(() => motion.value !== 'reduce');

function curve(a: string, b: string): string {
    const p = pos[a]!;
    const q = pos[b]!;
    const mx = (p.x + q.x) / 2 - (q.y - p.y) * 0.15;
    const my = (p.y + q.y) / 2 + (q.x - p.x) * 0.15;
    return `M${p.x.toFixed(1)},${p.y.toFixed(1)} Q${mx.toFixed(1)},${my.toFixed(1)} ${q.x.toFixed(1)},${q.y.toFixed(1)}`;
}

function label(city: City): { dx: number; dy: number; anchor: 'start' | 'middle' | 'end' } {
    switch (city.label) {
        case 'left':
            return { dx: -10, dy: 4, anchor: 'end' };
        case 'below':
            return { dx: 0, dy: 19, anchor: 'middle' };
        case 'above':
            return { dx: 0, dy: -12, anchor: 'middle' };
        default:
            return { dx: 10, dy: 4, anchor: 'start' };
    }
}
</script>

<template>
    <svg
        :viewBox="`-30 -24 ${W + 60} ${H + 48}`"
        class="h-auto w-full"
        role="img"
        aria-label="Carte schématique du réseau de démonstration en Afrique de l'Ouest"
        data-testid="network-map"
    >
        <defs>
            <pattern :id="`${uid}-dots`" width="14" height="14" patternUnits="userSpaceOnUse">
                <circle cx="1.5" cy="1.5" r="1.1" fill="#FFFFFF" fill-opacity="0.07" />
            </pattern>
            <radialGradient :id="`${uid}-glow`">
                <stop offset="0%" stop-color="#F97316" stop-opacity="0.45" />
                <stop offset="100%" stop-color="#F97316" stop-opacity="0" />
            </radialGradient>
        </defs>

        <rect :x="-30" :y="-24" :width="W + 60" :height="H + 48" :fill="`url(#${uid}-dots)`" />

        <!-- Golfe de Guinée -->
        <path
            :d="`M-30 ${y(5.9)} C ${x(-6)} ${y(4.4)}, ${x(-1)} ${y(5.4)}, ${x(1.6)} ${y(6)} S ${x(3.4)} ${y(6.3)}, ${W + 30} ${y(6.1)} L ${W + 30} ${H + 24} L -30 ${H + 24} Z`"
            fill="#38BDF8"
            fill-opacity="0.06"
        />
        <text :x="x(-0.9)" :y="y(4.75)" text-anchor="middle" fill="#7DD3FC" fill-opacity="0.4" class="text-[10px] tracking-[0.3em] italic">
            GOLFE DE GUINÉE
        </text>

        <text
            v-for="c in countries"
            :key="c.name"
            :x="x(c.lon)"
            :y="y(c.lat)"
            text-anchor="middle"
            fill="#FFFFFF"
            fill-opacity="0.13"
            class="text-[10px] font-semibold tracking-[0.25em]"
        >
            {{ c.name }}
        </text>

        <g v-for="([a, b, busy], i) in links" :key="`${a}-${b}`">
            <path :id="`${uid}-route-${i}`" :d="curve(a, b)" fill="none" stroke="#6EE7B7" stroke-opacity="0.22" stroke-width="1.5" />
            <path
                :d="curve(a, b)"
                fill="none"
                stroke="#6EE7B7"
                stroke-opacity="0.7"
                stroke-width="1.6"
                stroke-linecap="round"
                stroke-dasharray="3 9"
                :class="animate ? 'route-flow' : ''"
            />
            <circle v-if="busy && animate" r="2.6" fill="#F97316" data-testid="map-vehicle">
                <animateMotion :dur="`${7 + i}s`" repeatCount="indefinite" :begin="`-${i * 1.3}s`" rotate="auto">
                    <mpath :href="`#${uid}-route-${i}`" />
                </animateMotion>
            </circle>
        </g>

        <g v-for="city in cities" :key="city.name">
            <circle
                v-if="city.hub"
                :cx="pos[city.name]!.x"
                :cy="pos[city.name]!.y"
                r="16"
                :fill="`url(#${uid}-glow)`"
                :class="animate ? 'hub-pulse' : ''"
            />
            <circle
                :cx="pos[city.name]!.x"
                :cy="pos[city.name]!.y"
                :r="city.hub ? 5.5 : 3.8"
                :fill="city.hub ? '#F97316' : '#34D399'"
                stroke="#0F172A"
                stroke-width="1.5"
            />
            <text
                :x="pos[city.name]!.x + label(city).dx"
                :y="pos[city.name]!.y + label(city).dy"
                :text-anchor="label(city).anchor"
                :fill="city.hub ? '#FFFFFF' : '#CBD5E1'"
                :class="city.hub ? 'text-[12.5px] font-semibold' : 'text-[11.5px] font-medium'"
            >
                {{ city.name }}
            </text>
        </g>
    </svg>
</template>

<style scoped>
.route-flow {
    animation: route-flow 2.4s linear infinite;
}

.hub-pulse {
    transform-box: fill-box;
    transform-origin: center;
    animation: hub-pulse 3s ease-in-out infinite;
}

@keyframes route-flow {
    to {
        stroke-dashoffset: -24;
    }
}

@keyframes hub-pulse {
    0%,
    100% {
        opacity: 0.55;
        transform: scale(0.85);
    }

    50% {
        opacity: 1;
        transform: scale(1.15);
    }
}
</style>
