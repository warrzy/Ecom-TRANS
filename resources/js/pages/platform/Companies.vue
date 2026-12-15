<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head } from '@inertiajs/vue3';

defineProps<{
    companies: {
        uuid: string;
        name: string;
        legal_name: string | null;
        country: string;
        status: string;
        status_label: string;
        members: number;
        created_at: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Compagnies" />
    <AppLayout title="Compagnies" :breadcrumbs="[{ title: 'Administration ECOM TOUCH', href: '/super-admin' }, { title: 'Compagnies' }]">
        <div class="space-y-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Compagnies clientes</h1>
                <p class="mt-1 text-sm text-muted-foreground">Fiche d’identité et effectif. Suspension et abonnements : LOOP 03.</p>
            </div>
            <ul class="divide-y rounded-xl border bg-card" data-testid="platform-companies">
                <li v-for="c in companies" :key="c.uuid" class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ c.name }}</p>
                        <p class="text-sm text-muted-foreground">{{ c.legal_name ?? '—' }} · {{ c.country }}</p>
                    </div>
                    <p class="text-sm text-muted-foreground">{{ c.members }} collaborateur(s)</p>
                    <p v-if="c.created_at" class="text-sm text-muted-foreground">
                        depuis {{ formatDate(c.created_at, { month: 'short', year: 'numeric' }) }}
                    </p>
                    <Badge :variant="c.status === 'active' ? 'default' : 'warning'">{{ c.status_label }}</Badge>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
