<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
    <p data-slot="card-description" :class="cn('mt-1 text-xs text-muted-foreground', props.class)"><slot /></p>
</template>
