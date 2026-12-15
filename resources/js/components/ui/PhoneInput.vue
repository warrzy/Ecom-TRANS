<script setup lang="ts">
import type { PhoneCountry } from '@/types';
import { ChevronDown } from '@lucide/vue';
import { computed, watch } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ countries: PhoneCountry[] }>();
const number = defineModel<string>({ default: '' });
const country = defineModel<string>('country', { default: 'BF' });
const current = computed(() => props.countries.find((c) => c.code === country.value));

/**
 * Un numéro reçu au format international (+22670123456) est décomposé :
 * le pays est sélectionné et seul le numéro national reste dans le champ,
 * pour ne jamais afficher l'indicatif deux fois.
 */
watch(
    number,
    (value) => {
        const compact = value.replace(/[\s.-]/g, '');
        if (!compact.startsWith('+')) return;
        const match = [...props.countries].sort((a, b) => b.dial_code.length - a.dial_code.length).find((c) => compact.startsWith(c.dial_code));
        if (!match) return;
        country.value = match.code;
        number.value = compact.slice(match.dial_code.length).replace(/(\d{2})(?=\d)/g, '$1 ');
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="flex h-11 w-full overflow-hidden rounded-lg border border-input bg-card shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/40 sm:h-10"
    >
        <div class="relative flex shrink-0 items-center border-r bg-muted/40">
            <select
                v-model="country"
                aria-label="Indicatif du pays"
                class="h-full cursor-pointer appearance-none bg-transparent pr-7 pl-3 text-sm outline-none"
                data-testid="phone-country"
            >
                <option v-for="c in countries" :key="c.code" :value="c.code">{{ c.code }} {{ c.dial_code }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-2 size-3.5 text-muted-foreground" aria-hidden="true" />
        </div>
        <input
            v-bind="$attrs"
            v-model="number"
            type="tel"
            inputmode="tel"
            autocomplete="tel-national"
            :placeholder="current?.example ?? ''"
            class="min-w-0 flex-1 bg-transparent px-3 text-sm outline-none placeholder:text-muted-foreground"
        />
    </div>
</template>
