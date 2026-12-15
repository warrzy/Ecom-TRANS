<script setup lang="ts">
import AuditList from '@/components/workspace/AuditList.vue';
import Alert from '@/components/ui/Alert.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import type { AuditEntry } from '@/types/workspace';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, KeyRound, LifeBuoy, Mail, UserCheck, UserX } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    company: { name: string | null; country: string | null; role: string | null; support: boolean; support_expires_at: string | null };
    stats: { active: number; suspended: number; pending_invitations: number; custom_roles: number; support_active: number } | null;
    activity: AuditEntry[] | null;
}>();

const { can } = usePermissions();

const tiles = computed(() =>
    props.stats === null
        ? []
        : [
              { label: 'Collaborateurs actifs', value: props.stats.active, icon: UserCheck, href: '/app/collaborateurs?status=active', show: true },
              { label: 'Suspendus', value: props.stats.suspended, icon: UserX, href: '/app/collaborateurs?status=suspended', show: true },
              { label: 'Invitations en attente', value: props.stats.pending_invitations, icon: Mail, href: '/app/invitations', show: true },
              { label: 'Rôles personnalisés', value: props.stats.custom_roles, icon: KeyRound, href: '/app/roles', show: can('roles.view') },
              {
                  label: 'Accès support en cours',
                  value: props.stats.support_active,
                  icon: LifeBuoy,
                  href: '/app/acces-support',
                  show: can('support_access.view'),
              },
          ].filter((t) => t.show),
);
</script>

<template>
    <Head :title="`Tableau de bord — ${company.name}`" />
    <AppLayout title="Tableau de bord" :breadcrumbs="[{ title: company.name ?? 'Compagnie' }, { title: 'Tableau de bord' }]">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight" data-testid="workspace-title">{{ company.name }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">{{ company.role }} · {{ company.country }}</p>
            </div>

            <Alert v-if="company.support" tone="warning">
                Accès support ECOM TOUCH en lecture seule, accordé par la compagnie
                <template v-if="company.support_expires_at">, fin {{ formatRelative(company.support_expires_at) }}</template
                >.
            </Alert>

            <div v-if="tiles.length" class="grid grid-cols-2 gap-3 lg:grid-cols-5" data-testid="workspace-stats">
                <Link
                    v-for="tile in tiles"
                    :key="tile.label"
                    :href="tile.href"
                    class="group rounded-xl border bg-card p-4 shadow-xs transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <component :is="tile.icon" class="size-5 text-primary" aria-hidden="true" />
                    <p class="mt-3 text-2xl font-bold tabular-nums">{{ tile.value }}</p>
                    <p class="text-xs text-muted-foreground">{{ tile.label }}</p>
                </Link>
            </div>

            <Card v-if="activity !== null">
                <CardHeader class="flex-row items-center justify-between">
                    <CardTitle>Activité récente</CardTitle>
                    <Link href="/app/journal" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                        >Tout le journal<ChevronRight class="size-4" aria-hidden="true"
                    /></Link>
                </CardHeader>
                <CardContent>
                    <AuditList v-if="activity.length" :entries="activity" />
                    <p v-else class="text-sm text-muted-foreground">Aucune action enregistrée pour le moment.</p>
                </CardContent>
            </Card>

            <p v-if="stats === null && activity === null" class="text-sm text-muted-foreground">
                Les modules de votre fonction (billetterie, colis, caisse…) apparaîtront ici dès leur mise en service ; ils sont présentés sur la
                <Link href="/feuille-de-route" class="font-medium text-primary hover:underline">feuille de route</Link>.
            </p>
        </div>
    </AppLayout>
</template>
