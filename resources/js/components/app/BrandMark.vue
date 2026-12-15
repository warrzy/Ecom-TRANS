<script setup lang="ts">
/** Icône TRANSPRO : un « T » formé d'une route en perspective et un point de destination. */
withDefaults(defineProps<{ size?: number; tone?: 'dark' | 'light' }>(), { size: 32, tone: 'dark' });
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 64 64" aria-hidden="true" class="shrink-0">
        <rect width="64" height="64" rx="16" :fill="tone === 'dark' ? '#0F172A' : '#ECFDF5'" />
        <path
            d="M13 17.5h38a4.5 4.5 0 0 1 0 9H38.6l-3.4 24.2a3.24 3.24 0 0 1-6.4 0L25.4 26.5H13a4.5 4.5 0 0 1 0-9z"
            :fill="tone === 'dark' ? '#10B981' : '#059669'"
        />
        <path d="M32 30.5v3.2M32 38v3.2M32 45.5v2.4" :stroke="tone === 'dark' ? '#0F172A' : '#ECFDF5'" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="49.5" cy="46.5" r="5.5" fill="#F97316" />
        <circle cx="49.5" cy="46.5" r="2" :fill="tone === 'dark' ? '#0F172A' : '#ECFDF5'" />
    </svg>
</template>
