<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, CircleAlert, CircleCheck, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    account: {
        type: string;
        type_label: string;
        email: string | null;
        email_verified: boolean;
        phone: string | null;
        phone_verified: boolean;
        two_factor: boolean;
        two_factor_required: boolean;
        last_login_at: string | null;
        active_sessions: number;
    };
    memberships: { company: string; role: string; joined_at: string | null }[];
}>();

const page = usePage();
const activeCompany = computed(() => page.props.tenancy?.active ?? null);
const user = computed(() => page.props.auth.user);

const checks = computed(() => [
    { label: 'Adresse e-mail confirmée', ok: props.account.email_verified, href: '/email/verification', show: props.account.email !== null },
    { label: 'Téléphone vérifié', ok: props.account.phone_verified, href: '/telephone/verification', show: props.account.phone !== null },
    {
        label: props.account.two_factor_required ? 'Double authentification (obligatoire)' : 'Double authentification',
        ok: props.account.two_factor,
        href: '/compte/securite',
        show: true,
    },
]);
</script>

<template>
    <AppLayout title="Mon espace" :breadcrumbs="[{ title: 'Mon espace' }]">
        <div class="mx-auto flex max-w-5xl flex-col gap-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight" data-testid="space-title">Bonjour {{ user?.first_name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <Badge variant="secondary">{{ account.type_label }}</Badge>
                    <span v-if="account.last_login_at">Dernière connexion {{ formatRelative(account.last_login_at) }}</span>
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <div>
                            <CardTitle>Sécurité du compte</CardTitle>
                            <CardDescription>Points à vérifier pour protéger votre accès</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <ul class="flex flex-col divide-y" data-testid="security-checklist">
                            <li v-for="check in checks.filter((c) => c.show)" :key="check.label">
                                <Link :href="check.href" class="flex items-center gap-3 py-3 text-sm hover:text-primary">
                                    <component
                                        :is="check.ok ? CircleCheck : CircleAlert"
                                        :class="cn('size-5 shrink-0', check.ok ? 'text-success' : 'text-warning')"
                                        aria-hidden="true"
                                    />
                                    <span class="flex-1">{{ check.label }}</span>
                                    <span class="text-xs text-muted-foreground">{{ check.ok ? 'OK' : 'À faire' }}</span>
                                    <ChevronRight class="size-4 text-muted-foreground" aria-hidden="true" />
                                </Link>
                            </li>
                            <li>
                                <Link href="/compte/sessions" class="flex items-center gap-3 py-3 text-sm hover:text-primary">
                                    <CircleCheck class="size-5 shrink-0 text-info" aria-hidden="true" />
                                    <span class="flex-1"
                                        >{{ account.active_sessions }} session{{ account.active_sessions > 1 ? 's' : '' }} active{{
                                            account.active_sessions > 1 ? 's' : ''
                                        }}</span
                                    >
                                    <ChevronRight class="size-4 text-muted-foreground" aria-hidden="true" />
                                </Link>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div>
                            <CardTitle>Compagnies</CardTitle>
                            <CardDescription>Espaces compagnie auxquels vous êtes rattaché</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <ul v-if="memberships.length" class="flex flex-col gap-3">
                            <li v-for="m in memberships" :key="m.company" class="flex items-center gap-3 rounded-lg border p-3">
                                <span class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                    ><Building2 class="size-4" aria-hidden="true"
                                /></span>
                                <div class="text-sm">
                                    <p class="font-medium">{{ m.company }}</p>
                                    <p class="text-xs text-muted-foreground">{{ m.role }}</p>
                                </div>
                            </li>
                        </ul>
                        <EmptyState
                            v-else
                            :icon="Building2"
                            title="Aucune compagnie"
                            :description="
                                account.type === 'traveler'
                                    ? 'Votre compte voyageur n\'est rattaché à aucune compagnie.'
                                    : 'Votre rattachement apparaîtra ici après validation.'
                            "
                        />
                        <div v-if="activeCompany" class="mt-4 flex flex-wrap items-center gap-3">
                            <Link
                                href="/app"
                                class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                                data-testid="open-workspace"
                                >Ouvrir l’espace {{ activeCompany.name }}<ChevronRight class="size-4" aria-hidden="true"
                            /></Link>
                            <Link v-if="memberships.length > 1" href="/compagnies" class="text-sm font-medium text-primary hover:underline"
                                >Changer de compagnie</Link
                            >
                        </div>
                        <p v-else class="mt-4 text-xs text-muted-foreground">
                            Les outils de gestion de compagnie s'ouvrent progressivement selon votre rôle.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
