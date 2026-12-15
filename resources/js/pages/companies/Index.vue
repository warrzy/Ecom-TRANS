<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { Building2, CircleCheck, LifeBuoy } from '@lucide/vue';

interface CompanyRow {
    uuid: string;
    name: string;
    country: string;
    role: string;
    kind: 'member' | 'support';
    status: string;
    status_label: string;
    company_active: boolean;
    usable: boolean;
    expires_at: string | null;
    current: boolean;
    last_active_at: string | null;
}

defineProps<{ companies: CompanyRow[] }>();

function activate(uuid: string): void {
    router.post(`/compagnies/${uuid}/activer`);
}

function unavailableReason(company: CompanyRow): string {
    if (!company.company_active) return 'Compagnie suspendue par ECOM TOUCH';
    if (company.status !== 'active') return `Accès ${company.status_label.toLowerCase()}`;
    return 'Accès expiré';
}
</script>

<template>
    <Head title="Mes compagnies" />
    <AppLayout title="Mes compagnies" :breadcrumbs="[{ title: 'Mon espace', href: '/espace' }, { title: 'Mes compagnies' }]">
        <div class="mx-auto max-w-3xl space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Mes compagnies</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Choisissez la compagnie dans laquelle vous travaillez. Vos droits, vos menus et les données affichées dépendent de ce choix.
                </p>
            </div>

            <EmptyState
                v-if="companies.length === 0"
                :icon="Building2"
                title="Aucune compagnie"
                description="Votre compte n'est rattaché à aucune compagnie. Une compagnie peut vous inviter, ou vous pouvez inscrire la vôtre."
            />

            <ul v-else class="space-y-3" data-testid="company-list">
                <li v-for="company in companies" :key="company.uuid">
                    <Card :class="company.current ? 'border-primary ring-1 ring-primary/30' : ''">
                        <CardContent class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <LifeBuoy v-if="company.kind === 'support'" class="size-5" aria-hidden="true" />
                                <Building2 v-else class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-semibold">
                                    {{ company.name }}
                                    <Badge v-if="company.current" data-testid="company-current"><CircleCheck aria-hidden="true" />Active</Badge>
                                    <Badge v-if="company.kind === 'support'" variant="highlight">Accès support</Badge>
                                    <Badge v-if="!company.usable" variant="destructive">{{ unavailableReason(company) }}</Badge>
                                </p>
                                <p class="mt-0.5 text-sm text-muted-foreground">
                                    {{ company.role }} · {{ company.country }}
                                    <template v-if="company.expires_at"> · expire {{ formatRelative(company.expires_at) }}</template>
                                    <template v-else-if="company.last_active_at">
                                        · dernière utilisation {{ formatRelative(company.last_active_at) }}</template
                                    >
                                </p>
                            </div>
                            <Button
                                v-if="company.usable && !company.current"
                                variant="outline"
                                class="w-full sm:w-auto"
                                :data-testid="`activate-${company.uuid}`"
                                @click="activate(company.uuid)"
                            >
                                Travailler dans cette compagnie
                            </Button>
                        </CardContent>
                    </Card>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
