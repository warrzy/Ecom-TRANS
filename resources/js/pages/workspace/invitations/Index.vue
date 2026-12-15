<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import InviteDialog from '@/components/workspace/InviteDialog.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRelative } from '@/lib/format';
import { invitationStates } from '@/lib/members';
import type { Invitation, Option } from '@/types/workspace';
import { Head, router } from '@inertiajs/vue3';
import { MailPlus, RotateCw, Send, X } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{ invitations: Invitation[]; invitable: Option[]; smsAvailable: boolean }>();

const { can } = usePermissions();
const inviting = ref(false);
const state = ref('');
const toRevoke = ref<Invitation | null>(null);
const revokeOpen = computed({ get: () => toRevoke.value !== null, set: (v: boolean) => (v ? null : (toRevoke.value = null)) });

const stateOptions = Object.entries(invitationStates).map(([value, meta]) => ({ value, label: meta.label }));
const visible = computed(() => (state.value ? props.invitations.filter((i) => i.state === state.value) : props.invitations));

function resend(invitation: Invitation): void {
    router.post(`/app/invitations/${invitation.id}/relancer`, {}, { preserveScroll: true });
}
function revoke(): void {
    if (toRevoke.value) router.delete(`/app/invitations/${toRevoke.value.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Invitations" />
    <AppLayout title="Invitations" :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Invitations' }]">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Invitations</h1>
                    <p class="mt-1 text-sm text-muted-foreground">Chaque lien est personnel, à usage unique et valable 7 jours.</p>
                </div>
                <div class="flex gap-2">
                    <NativeSelect v-model="state" label="Filtrer par état" :options="stateOptions" placeholder="Tous les états" class="w-44" />
                    <Button v-if="can('members.create')" data-testid="invite-open" @click="inviting = true"
                        ><MailPlus aria-hidden="true" />Inviter</Button
                    >
                </div>
            </div>

            <EmptyState v-if="visible.length === 0" :icon="Send" title="Aucune invitation" description="Les invitations envoyées apparaîtront ici." />

            <ul v-else class="divide-y rounded-xl border bg-card" data-testid="invitations-list">
                <li v-for="i in visible" :key="i.id" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center" data-testid="invitation-row">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2 font-medium">
                            {{ i.name ?? i.email ?? i.phone }}
                            <Badge :variant="invitationStates[i.state].variant">{{ invitationStates[i.state].label }}</Badge>
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ i.role }}<template v-if="i.name"> · {{ i.email ?? i.phone }}</template>
                            <template v-if="i.state === 'pending'"> · expire {{ formatRelative(i.expires_at) }}</template>
                            <template v-else-if="i.state === 'accepted' && i.accepted_at">
                                · acceptée le {{ formatDate(i.accepted_at, { dateStyle: 'medium' }) }}</template
                            >
                        </p>
                    </div>
                    <div v-if="can('members.create') && (i.state === 'pending' || i.state === 'expired')" class="flex gap-2">
                        <Button variant="outline" size="sm" data-testid="invitation-resend" @click="resend(i)"
                            ><RotateCw aria-hidden="true" />Relancer</Button
                        >
                        <Button v-if="i.state === 'pending'" variant="ghost" size="sm" data-testid="invitation-revoke" @click="toRevoke = i"
                            ><X aria-hidden="true" />Annuler</Button
                        >
                    </div>
                </li>
            </ul>
        </div>

        <InviteDialog v-if="can('members.create')" v-model:open="inviting" :roles="invitable" :sms-available="smsAvailable" />
        <ConfirmDialog
            v-model:open="revokeOpen"
            title="Annuler cette invitation ?"
            description="Le lien envoyé ne fonctionnera plus. Vous pourrez envoyer une nouvelle invitation plus tard."
            confirm-label="Annuler l’invitation"
            cancel-label="Garder"
            destructive
            @confirm="revoke"
        />
    </AppLayout>
</template>
