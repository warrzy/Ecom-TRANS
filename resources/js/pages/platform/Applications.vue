<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { Inbox } from '@lucide/vue';

defineProps<{
    applications: {
        id: number;
        company_name: string;
        country_code: string;
        city: string;
        fleet_size: number | null;
        status: string;
        status_label: string;
        manager: string;
        created_at: string | null;
    }[];
}>();
const variant = (status: string) => (status === 'pending' ? 'warning' : status === 'approved' ? 'default' : 'secondary');
</script>

<template>
    <Head title="Demandes d’inscription" />
    <AppLayout title="Demandes d’inscription" :breadcrumbs="[{ title: 'Administration ECOM TOUCH', href: '/super-admin' }, { title: 'Demandes' }]">
        <div class="space-y-5">
            <h1 class="text-2xl font-bold tracking-tight">Demandes d’inscription</h1>
            <Alert tone="info"
                >La validation à l’écran arrive avec la LOOP 03. D’ici là : <code>php artisan identity:company-applications</code>.</Alert
            >
            <EmptyState v-if="applications.length === 0" :icon="Inbox" title="Aucune demande" />
            <ul v-else class="divide-y rounded-xl border bg-card" data-testid="platform-applications">
                <li v-for="a in applications" :key="a.id" class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ a.company_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ a.manager }} · {{ a.city }} ({{ a.country_code }})<template v-if="a.fleet_size">
                                · {{ a.fleet_size }} véhicules</template
                            >
                        </p>
                    </div>
                    <p v-if="a.created_at" class="text-sm text-muted-foreground">{{ formatRelative(a.created_at) }}</p>
                    <Badge :variant="variant(a.status)">{{ a.status_label }}</Badge>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
