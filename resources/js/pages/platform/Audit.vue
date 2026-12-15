<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import AuditList from '@/components/workspace/AuditList.vue';
import Pager from '@/components/workspace/Pager.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AuditEntry, PageLinks, PageMeta } from '@/types/workspace';
import { Head } from '@inertiajs/vue3';

defineProps<{ entries: AuditEntry[]; meta: PageMeta; links: PageLinks }>();
</script>

<template>
    <Head title="Journal de la plateforme" />
    <AppLayout title="Journal plateforme" :breadcrumbs="[{ title: 'Administration ECOM TOUCH', href: '/super-admin' }, { title: 'Journal' }]">
        <div class="space-y-5">
            <h1 class="text-2xl font-bold tracking-tight">Journal de la plateforme</h1>
            <Card>
                <CardContent class="pt-2">
                    <AuditList v-if="entries.length" :entries="entries" />
                    <p v-else class="py-6 text-center text-sm text-muted-foreground">Aucun événement.</p>
                </CardContent>
            </Card>
            <Pager :meta="meta" :links="links" noun="événements" />
        </div>
    </AppLayout>
</template>
