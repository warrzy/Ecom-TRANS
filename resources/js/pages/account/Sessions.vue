<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import FormField from '@/components/ui/FormField.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRelative } from '@/lib/format';
import { router, useForm } from '@inertiajs/vue3';
import { LogOut, Monitor, ShieldAlert, Smartphone, Tablet } from '@lucide/vue';
import { DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { ref } from 'vue';

interface DeviceSession {
    id: string;
    browser: string | null;
    platform: string | null;
    device: string | null;
    ip_address: string | null;
    created_at: string;
    last_activity_at: string;
    remember: boolean;
    current: boolean;
}

defineProps<{
    sessions: DeviceSession[];
    history: {
        id: number;
        type: string;
        label: string;
        ip_address: string | null;
        agent: { browser: string; platform: string };
        created_at: string;
    }[];
}>();

const icons = { mobile: Smartphone, tablet: Tablet, desktop: Monitor } as const;
const toRevoke = ref<DeviceSession | null>(null);
const passwordDialog = ref<'others' | 'all' | null>(null);
const form = useForm({ password: '' });

function submitPassword(): void {
    const url = passwordDialog.value === 'all' ? '/compte/sessions/toutes' : '/compte/sessions/autres';
    form.post(url, { preserveScroll: true, onSuccess: () => (passwordDialog.value = null), onFinish: () => form.reset() });
}
</script>

<template>
    <AppLayout title="Sessions" :breadcrumbs="[{ title: 'Mon espace', href: '/espace' }, { title: 'Sessions et appareils' }]">
        <div class="mx-auto flex max-w-4xl flex-col gap-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Sessions et appareils</h1>
                    <p class="mt-1 text-sm text-muted-foreground">Fermez les sessions que vous ne reconnaissez pas.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" data-testid="revoke-others" @click="passwordDialog = 'others'"
                        ><LogOut aria-hidden="true" />Déconnecter les autres appareils</Button
                    >
                    <Button variant="destructive" data-testid="revoke-all" @click="passwordDialog = 'all'"
                        ><ShieldAlert aria-hidden="true" />Tout révoquer</Button
                    >
                </div>
            </div>

            <Card>
                <ul class="divide-y" data-testid="sessions-list">
                    <li v-for="s in sessions" :key="s.id" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center" data-testid="session-row">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                            <component
                                :is="icons[(s.device ?? 'desktop') as keyof typeof icons] ?? Monitor"
                                class="size-5 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </span>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                {{ s.browser }} · {{ s.platform }}
                                <Badge v-if="s.current" data-testid="current-session">Cet appareil</Badge>
                                <Badge v-if="s.remember" variant="secondary">Se souvenir de moi</Badge>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                IP {{ s.ip_address ?? '—' }} · connecté le
                                {{ formatDate(s.created_at, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) }} · activité
                                {{ formatRelative(s.last_activity_at) }}
                            </p>
                        </div>
                        <Button
                            v-if="!s.current"
                            variant="ghost"
                            size="sm"
                            class="text-destructive"
                            data-testid="revoke-session"
                            @click="toRevoke = s"
                            >Révoquer</Button
                        >
                    </li>
                </ul>
            </Card>

            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Historique de connexion et de sécurité</CardTitle>
                        <CardDescription>30 derniers événements</CardDescription>
                    </div>
                </CardHeader>
                <CardContent class="pt-3">
                    <ol class="divide-y text-sm" data-testid="security-history">
                        <li v-for="e in history" :key="e.id" class="flex flex-col gap-0.5 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                            <span class="font-medium">{{ e.label }}</span>
                            <span class="text-xs text-muted-foreground"
                                >{{ e.agent.browser }} · {{ e.agent.platform }} · {{ e.ip_address }} · {{ formatRelative(e.created_at) }}</span
                            >
                        </li>
                    </ol>
                </CardContent>
            </Card>
        </div>

        <ConfirmDialog
            :open="toRevoke !== null"
            title="Révoquer cette session ?"
            :description="`${toRevoke?.browser} · ${toRevoke?.platform} sera déconnecté immédiatement.`"
            confirm-label="Révoquer"
            destructive
            @update:open="(v) => !v && (toRevoke = null)"
            @confirm="toRevoke && router.delete(`/compte/sessions/${toRevoke.id}`, { preserveScroll: true, onFinish: () => (toRevoke = null) })"
        />

        <DialogRoot :open="passwordDialog !== null" @update:open="(v) => !v && (passwordDialog = null)">
            <DialogPortal>
                <DialogOverlay class="fixed inset-0 z-50 bg-night/60 backdrop-blur-[2px]" />
                <DialogContent
                    class="fixed top-1/2 left-1/2 z-50 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-xl border bg-card p-6 shadow-xl"
                    data-testid="sessions-password-dialog"
                >
                    <DialogTitle class="text-base font-semibold">{{
                        passwordDialog === 'all' ? 'Révoquer toutes les sessions' : 'Déconnecter les autres appareils'
                    }}</DialogTitle>
                    <DialogDescription class="mt-2 text-sm text-muted-foreground">
                        {{
                            passwordDialog === 'all'
                                ? "Toutes les sessions, y compris celle-ci, ainsi que les jetons d'accès seront révoqués. Utilisez cette option si vous suspectez une compromission."
                                : 'Tous les autres appareils seront déconnectés.'
                        }}
                    </DialogDescription>
                    <form class="mt-5 flex flex-col gap-4" novalidate @submit.prevent="submitPassword">
                        <FormField
                            v-slot="{ id, describedBy, invalid }"
                            label="Confirmez avec votre mot de passe"
                            :error="form.errors.password"
                            required
                        >
                            <PasswordInput
                                :id="id"
                                v-model="form.password"
                                autocomplete="current-password"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                            />
                        </FormField>
                        <div class="flex justify-end gap-2">
                            <Button type="button" variant="outline" @click="passwordDialog = null">Annuler</Button>
                            <Button
                                type="submit"
                                :variant="passwordDialog === 'all' ? 'destructive' : 'default'"
                                :disabled="form.processing"
                                data-testid="sessions-password-submit"
                                >Confirmer</Button
                            >
                        </div>
                    </form>
                </DialogContent>
            </DialogPortal>
        </DialogRoot>
    </AppLayout>
</template>
