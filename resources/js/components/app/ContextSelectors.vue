<script setup lang="ts">
import NativeSelect from '@/components/ui/NativeSelect.vue';
import type { DemoContext } from '@/types';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ context: DemoContext }>();

const company = computed({
    get: () => props.context.filters.company,
    set: (value: string) => visit({ company: value }),
});

const agency = computed({
    get: () => props.context.filters.agency ?? '',
    set: (value: string) => visit({ company: props.context.filters.company, ...(value ? { agency: value } : {}) }),
});

const companyOptions = computed(() => props.context.companies.map((c) => ({ value: c.slug, label: `${c.name} (démo)` })));
const agencyOptions = computed(() => props.context.agencies.map((a) => ({ value: a.slug, label: `${a.name} — ${a.city}` })));

function visit(query: Record<string, string>): void {
    router.get('/dashboard', query, { preserveScroll: true, replace: true });
}
</script>

<template>
    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row" data-testid="context-selectors">
        <NativeSelect v-model="company" label="Compagnie" :options="companyOptions" class="sm:w-52" data-testid="company-select" />
        <NativeSelect
            v-model="agency"
            label="Agence"
            :options="agencyOptions"
            placeholder="Toutes les agences"
            class="sm:w-60"
            data-testid="agency-select"
        />
    </div>
</template>
