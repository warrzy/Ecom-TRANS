<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AuditList from '@/components/workspace/AuditList.vue';
import Pager from '@/components/workspace/Pager.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AuditEntry, Option, PageLinks, PageMeta } from '@/types/workspace';
import { Head, router } from '@inertiajs/vue3';
import { ScrollText } from '@lucide/vue';
import { ref, watch } from 'vue';

const props = defineProps<{ filters: { action: string }; entries: AuditEntry[]; meta: PageMeta; links: PageLinks; groups: Option[] }>();
const action = ref(props.filters.action);
watch(action, (value) => router.get('/app/journal', value ? { action: value } : {}, { preserveState: true, replace: true }));
</script>

<template>
    <Head title="Journal d’audit" />
    <AppLayout title="Journal d’audit" :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Journal d’audit' }]">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Journal d’audit</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Actions sensibles de la compagnie. Ce journal ne peut être ni modifié ni supprimé.
                    </p>
                </div>
                <NativeSelect v-model="action" label="Filtrer par type" :options="groups" placeholder="Tous les événements" class="sm:w-56" />
            </div>
            <Card>
                <CardContent class="pt-2">
                    <AuditList v-if="entries.length" :entries="entries" />
                    <EmptyState v-else :icon="ScrollText" title="Aucun événement" description="Rien n’a encore été enregistré pour ce filtre." />
                </CardContent>
            </Card>
            <Pager :meta="meta" :links="links" noun="événements" />
        </div>
    </AppLayout>
</template>
