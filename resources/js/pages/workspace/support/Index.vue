<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelative } from '@/lib/format';
import type { Member } from '@/types/workspace';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LifeBuoy } from '@lucide/vue';

defineProps<{ grants: (Member & { usable: boolean })[]; maxHours: number }>();
const { can } = usePermissions();
const form = useForm({ email: '', hours: '4', reason: '' });

function grant(): void {
    form.post('/app/acces-support', { preserveScroll: true, onSuccess: () => form.reset() });
}
function revoke(id: number): void {
    router.delete(`/app/acces-support/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Accès support" />
    <AppLayout title="Accès support" :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Accès support' }]">
        <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
            <div class="space-y-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Accès support ECOM TOUCH</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        L’équipe ECOM TOUCH n’accède jamais à vos données sans votre accord. Un accès accordé ici est temporaire, en lecture seule et
                        journalisé.
                    </p>
                </div>
                <p v-if="grants.length === 0" class="rounded-xl border bg-card p-6 text-center text-sm text-muted-foreground">
                    Aucun accès support accordé.
                </p>
                <ul v-else class="divide-y rounded-xl border bg-card" data-testid="support-list">
                    <li v-for="g in grants" :key="g.id" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <LifeBuoy class="size-5 shrink-0 text-highlight" aria-hidden="true" />
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                {{ g.name }}
                                <Badge :variant="g.usable ? 'warning' : 'secondary'">{{ g.usable ? 'En cours' : 'Terminé' }}</Badge>
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ g.status_reason }}
                                <template v-if="g.usable && g.expires_at"> · fin {{ formatRelative(g.expires_at) }}</template>
                            </p>
                        </div>
                        <Button v-if="g.usable && can('support_access.delete')" variant="outline" size="sm" @click="revoke(g.id)">Mettre fin</Button>
                    </li>
                </ul>
            </div>

            <Card v-if="can('support_access.create')">
                <CardHeader><CardTitle>Accorder un accès</CardTitle></CardHeader>
                <CardContent>
                    <form class="grid gap-4" data-testid="support-form" @submit.prevent="grant">
                        <FormField v-slot="{ id, describedBy, invalid }" label="E-mail de l’agent ECOM TOUCH" :error="form.errors.email" required>
                            <Input :id="id" v-model="form.email" type="email" :aria-describedby="describedBy" :aria-invalid="invalid || undefined" />
                        </FormField>
                        <FormField
                            v-slot="{ id, describedBy, invalid }"
                            :label="`Durée (heures, ${maxHours} max.)`"
                            :error="form.errors.hours"
                            required
                        >
                            <Input
                                :id="id"
                                v-model="form.hours"
                                type="number"
                                min="1"
                                :max="maxHours"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id, describedBy, invalid }"
                            label="Motif"
                            :error="form.errors.reason"
                            hint="Ex. : écart sur la clôture de caisse du 14/12"
                            required
                        >
                            <Input
                                :id="id"
                                v-model="form.reason"
                                maxlength="255"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <Alert tone="info">L’agent voit vos données en lecture seule (rôle Observateur) et ne peut rien modifier.</Alert>
                        <Button type="submit" :disabled="form.processing">Accorder l’accès</Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
