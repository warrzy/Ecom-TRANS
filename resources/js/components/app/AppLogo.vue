<script setup lang="ts">
import { useBrand } from '@/lib/brand';
import { cn } from '@/lib/utils';
import { computed, type HTMLAttributes } from 'vue';
import BrandMark from './BrandMark.vue';

/**
 * Logo TRANSPRO : horizontal (icône + nom + signature), compact (icône seule).
 * « inverted » : texte clair pour les fonds sombres.
 */
const props = withDefaults(defineProps<{ compact?: boolean; inverted?: boolean; size?: number; class?: HTMLAttributes['class'] }>(), {
    compact: false,
    inverted: false,
    size: 34,
});
const brand = useBrand();
const split = computed(() => {
    const name = brand.value.name;
    return name.endsWith('PRO') ? [name.slice(0, -3), 'PRO'] : [name, ''];
});
</script>

<template>
    <span :class="cn('flex items-center gap-2.5', props.class)">
        <BrandMark :size="size" />
        <span v-if="compact" class="sr-only">{{ brand.name }}</span>
        <span v-if="!compact" class="flex flex-col leading-none">
            <span class="text-[17px] font-extrabold tracking-tight">
                <span :class="inverted ? 'text-white' : 'text-foreground'">{{ split[0] }}</span><span
                    :class="inverted ? 'text-emerald-400' : 'text-primary'"
                    >{{ split[1] }}</span
                >
            </span>
            <span :class="cn('mt-1 text-[9.5px] font-semibold tracking-[0.14em] uppercase', inverted ? 'text-slate-400' : 'text-muted-foreground')">{{
                brand.signature
            }}</span>
        </span>
    </span>
</template>
