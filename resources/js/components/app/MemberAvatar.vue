<script setup lang="ts">
defineProps<{ name: string; initials: string; avatarUrl: string | null; size?: 'sm' | 'md' }>();
</script>

<template>
    <img v-if="avatarUrl" :src="avatarUrl" alt="" :class="['shrink-0 rounded-full object-cover', size === 'md' ? 'size-12' : 'size-9']" />
    <span
        v-else
        :class="[
            'flex shrink-0 items-center justify-center rounded-full bg-primary/10 font-semibold text-primary',
            size === 'md' ? 'size-12 text-base' : 'size-9 text-xs',
        ]"
        aria-hidden="true"
        >{{ initials }}</span
    >
</template>
