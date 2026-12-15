<script setup lang="ts">
/**
 * Carte schématique du réseau de démonstration (projection équirectangulaire
 * simple des coordonnées réelles des villes). Purement illustrative.
 */
const cities = [
    { name: 'Ouagadougou', lat: 12.37, lon: -1.52, hub: true },
    { name: 'Bobo-Dioulasso', lat: 11.18, lon: -4.29, hub: true },
    { name: 'Koudougou', lat: 12.25, lon: -2.36, label: 'below' },
    { name: 'Banfora', lat: 10.63, lon: -4.76 },
    { name: 'Ouahigouya', lat: 13.58, lon: -2.42 },
    { name: 'Bamako', lat: 12.64, lon: -8.0 },
    { name: 'Niamey', lat: 13.51, lon: 2.11 },
    { name: 'Lomé', lat: 6.13, lon: 1.22, label: 'left' },
    { name: 'Cotonou', lat: 6.37, lon: 2.39, label: 'below' },
    { name: 'Abidjan', lat: 5.36, lon: -4.01 },
] as const;

const links: [string, string][] = [
    ['Ouagadougou', 'Bobo-Dioulasso'],
    ['Ouagadougou', 'Koudougou'],
    ['Ouagadougou', 'Ouahigouya'],
    ['Ouagadougou', 'Niamey'],
    ['Ouagadougou', 'Lomé'],
    ['Ouagadougou', 'Cotonou'],
    ['Bobo-Dioulasso', 'Banfora'],
    ['Bobo-Dioulasso', 'Bamako'],
    ['Banfora', 'Abidjan'],
    ['Koudougou', 'Bobo-Dioulasso'],
];

const W = 440;
const H = 360;
const bounds = { minLon: -8.6, maxLon: 3.0, minLat: 4.8, maxLat: 14.2 };
const x = (lon: number) => ((lon - bounds.minLon) / (bounds.maxLon - bounds.minLon)) * W;
const y = (lat: number) => H - ((lat - bounds.minLat) / (bounds.maxLat - bounds.minLat)) * H;
const pos = Object.fromEntries(cities.map((c) => [c.name, { x: x(c.lon), y: y(c.lat) }]));

function labelOffset(city: (typeof cities)[number]): { dx: number; dy: number; anchor: 'start' | 'middle' | 'end' } {
    const placement = 'label' in city ? city.label : 'right';
    if (placement === 'left') return { dx: -9, dy: 4, anchor: 'end' };
    if (placement === 'below') return { dx: 0, dy: 18, anchor: 'middle' };
    return { dx: 9, dy: 4, anchor: 'start' };
}

function curve(a: string, b: string): string {
    const p = pos[a]!;
    const q = pos[b]!;
    const mx = (p.x + q.x) / 2 - (q.y - p.y) * 0.15;
    const my = (p.y + q.y) / 2 + (q.x - p.x) * 0.15;
    return `M${p.x},${p.y} Q${mx},${my} ${q.x},${q.y}`;
}
</script>

<template>
    <svg
        :viewBox="`-30 -20 ${W + 60} ${H + 40}`"
        class="h-auto w-full"
        role="img"
        aria-label="Carte schématique du réseau de démonstration en Afrique de l'Ouest"
    >
        <path
            v-for="[a, b] in links"
            :key="`${a}-${b}`"
            :d="curve(a, b)"
            fill="none"
            stroke="currentColor"
            stroke-opacity="0.35"
            stroke-width="1.5"
            stroke-dasharray="4 5"
            class="text-emerald-300"
        />
        <g v-for="city in cities" :key="city.name">
            <circle
                v-if="'hub' in city"
                :cx="pos[city.name]!.x"
                :cy="pos[city.name]!.y"
                r="11"
                class="fill-orange-brand/25 motion-safe:animate-pulse"
            />
            <circle
                :cx="pos[city.name]!.x"
                :cy="pos[city.name]!.y"
                :r="'hub' in city ? 5.5 : 4"
                :class="'hub' in city ? 'fill-orange-brand' : 'fill-emerald-400'"
            />
            <text
                :x="pos[city.name]!.x + labelOffset(city).dx"
                :y="pos[city.name]!.y + labelOffset(city).dy"
                :text-anchor="labelOffset(city).anchor"
                class="fill-slate-200 text-[12px] font-medium"
            >
                {{ city.name }}
            </text>
        </g>
    </svg>
</template>
