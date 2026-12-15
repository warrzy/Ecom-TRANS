<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
    <div data-slot="card-content" :class="cn('px-5 py-5', props.class)"><slot /></div>
</template>
