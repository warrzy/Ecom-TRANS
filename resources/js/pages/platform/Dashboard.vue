<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import AuditList from '@/components/workspace/AuditList.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AuditEntry } from '@/types/workspace';
import { Head, Link } from '@inertiajs/vue3';
import { Building2, Inbox, Users } from '@lucide/vue';

defineProps<{
    role: string | null;
    stats: { companies: Record<string, number>; pending_applications: number; users: number } | null;
    activity: AuditEntry[] | null;
    permissions: string[];
}>();
</script>

<template>
    <Head title="Administration de la plateforme" />
    <AppLayout title="Plateforme" :breadcrumbs="[{ title: 'Administration ECOM TOUCH' }, { title: 'Plateforme' }]">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Administration de la plateforme</h1>
                <p class="mt-1 text-sm text-muted-foreground">{{ role }} · Aucune donnée métier des compagnies n’est accessible depuis cet espace.</p>
            </div>
            <div v-if="stats" class="grid gap-3 sm:grid-cols-3" data-testid="platform-stats">
                <Link href="/super-admin/compagnies" class="rounded-xl border bg-card p-4 hover:border-primary/40">
                    <Building2 class="size-5 text-primary" aria-hidden="true" />
                    <p class="mt-3 text-2xl font-bold tabular-nums">{{ stats.companies.active ?? 0 }}</p>
                    <p class="text-xs text-muted-foreground">Compagnies actives · {{ stats.companies.suspended ?? 0 }} suspendue(s)</p>
                </Link>
                <Link href="/super-admin/demandes" class="rounded-xl border bg-card p-4 hover:border-primary/40">
                    <Inbox class="size-5 text-primary" aria-hidden="true" />
                    <p class="mt-3 text-2xl font-bold tabular-nums">{{ stats.pending_applications }}</p>
                    <p class="text-xs text-muted-foreground">Demandes d’inscription en attente</p>
                </Link>
                <div class="rounded-xl border bg-card p-4">
                    <Users class="size-5 text-primary" aria-hidden="true" />
                    <p class="mt-3 text-2xl font-bold tabular-nums">{{ stats.users }}</p>
                    <p class="text-xs text-muted-foreground">Comptes utilisateurs</p>
                </div>
            </div>
            <div class="grid gap-6 lg:grid-cols-2">
                <Card v-if="activity !== null">
                    <CardHeader><CardTitle>Événements de la plateforme</CardTitle></CardHeader>
                    <CardContent>
                        <AuditList v-if="activity.length" :entries="activity" />
                        <p v-else class="text-sm text-muted-foreground">Aucun événement.</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Vos droits</CardTitle></CardHeader>
                    <CardContent>
                        <ul class="grid gap-1.5 text-sm" data-testid="platform-permissions">
                            <li v-for="p in permissions" :key="p">{{ p }}</li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
