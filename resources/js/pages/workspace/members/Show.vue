<script setup lang="ts">
import MemberAvatar from '@/components/app/MemberAvatar.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Dialog from '@/components/ui/Dialog.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import AuditList from '@/components/workspace/AuditList.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { memberStatusVariant } from '@/lib/members';
import type { AuditEntry, Member, RoleItem } from '@/types/workspace';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Pause, Play, ShieldBan } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    member: Member;
    isSelf: boolean;
    effectivePermissions: { resource: string; label: string; available: boolean; actions: string[] }[];
    assignableRoles: RoleItem[];
    history: AuditEntry[] | null;
}>();

const { can } = usePermissions();
const editable = computed(() => !props.isSelf && props.member.status !== 'revoked' && props.member.kind === 'member');

const rolesForm = useForm({ roles: props.member.roles.map((r) => r.id) });
const systemRoles = computed(() => props.assignableRoles.filter((r) => r.system));
const customRoles = computed(() => props.assignableRoles.filter((r) => !r.system));

function toggleRole(id: number, checked: boolean): void {
    rolesForm.roles = checked ? [...rolesForm.roles, id] : rolesForm.roles.filter((r) => r !== id);
}
function saveRoles(): void {
    rolesForm.put(`/app/collaborateurs/${props.member.id}/roles`, { preserveScroll: true });
}

type Target = 'active' | 'suspended' | 'revoked';
const statusForm = useForm<{ status: Target; reason: string }>({ status: 'suspended', reason: '' });
const statusDialog = ref(false);
const statusCopy: Record<Target, { title: string; description: string; confirm: string }> = {
    suspended: {
        title: 'Suspendre ce collaborateur ?',
        description: 'Il perd immédiatement l’accès à la compagnie. Ses rôles sont conservés pour une réactivation.',
        confirm: 'Suspendre',
    },
    active: { title: 'Réactiver ce collaborateur ?', description: 'Il retrouve immédiatement ses rôles dans la compagnie.', confirm: 'Réactiver' },
    revoked: {
        title: 'Révoquer définitivement l’accès ?',
        description:
            'Tous ses rôles sont retirés. Pour le faire revenir, il faudra lui envoyer une nouvelle invitation. Son compte personnel reste intact.',
        confirm: 'Révoquer',
    },
};
function askStatus(target: Target): void {
    statusForm.reset();
    statusForm.status = target;
    statusDialog.value = true;
}
function submitStatus(): void {
    statusForm.post(`/app/collaborateurs/${props.member.id}/statut`, { preserveScroll: true, onSuccess: () => (statusDialog.value = false) });
}
</script>

<template>
    <Head :title="member.name" />
    <AppLayout
        :title="member.name"
        :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Collaborateurs', href: '/app/collaborateurs' }, { title: member.name }]"
    >
        <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-6">
                <div class="flex flex-wrap items-center gap-4">
                    <MemberAvatar :name="member.name" :initials="member.initials" :avatar-url="member.avatar_url" size="md" />
                    <div class="min-w-0 flex-1">
                        <h1 class="text-2xl font-bold tracking-tight" data-testid="member-name">{{ member.name }}</h1>
                        <p class="text-sm text-muted-foreground">{{ member.function }} · {{ member.email ?? member.phone }}</p>
                    </div>
                    <Badge :variant="memberStatusVariant[member.status]" data-testid="member-status">{{ member.status_label }}</Badge>
                </div>

                <Alert v-if="isSelf" tone="info">Vos propres rôles et votre statut ne peuvent être modifiés que par un autre administrateur.</Alert>
                <Alert v-if="member.status_reason && member.status !== 'active'" tone="warning">Motif : {{ member.status_reason }}</Alert>

                <Card>
                    <CardHeader>
                        <CardTitle>Fonction et rôles</CardTitle>
                        <CardDescription>
                            Une fonction (rôle système) est obligatoire ; les rôles personnalisés s’ajoutent. Vous ne pouvez attribuer que des droits
                            que vous possédez.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form v-if="editable && can('members.update')" class="space-y-5" data-testid="roles-form" @submit.prevent="saveRoles">
                            <fieldset>
                                <legend class="mb-2 text-sm font-medium">Fonctions</legend>
                                <div class="grid gap-1 sm:grid-cols-2">
                                    <Checkbox
                                        v-for="role in systemRoles"
                                        :key="role.id"
                                        :model-value="rolesForm.roles.includes(role.id)"
                                        :data-testid="`role-${role.name}`"
                                        @update:model-value="(v: boolean) => toggleRole(role.id, v)"
                                        >{{ role.label }}</Checkbox
                                    >
                                </div>
                            </fieldset>
                            <fieldset v-if="customRoles.length">
                                <legend class="mb-2 text-sm font-medium">Rôles personnalisés</legend>
                                <div class="grid gap-1 sm:grid-cols-2">
                                    <Checkbox
                                        v-for="role in customRoles"
                                        :key="role.id"
                                        :model-value="rolesForm.roles.includes(role.id)"
                                        @update:model-value="(v: boolean) => toggleRole(role.id, v)"
                                        >{{ role.label }}</Checkbox
                                    >
                                </div>
                            </fieldset>
                            <p v-if="rolesForm.errors.roles" class="text-xs font-medium text-destructive" role="alert">
                                {{ rolesForm.errors.roles }}
                            </p>
                            <Button type="submit" :disabled="rolesForm.processing || !rolesForm.isDirty" data-testid="roles-save">
                                <LoaderCircle v-if="rolesForm.processing" class="animate-spin" aria-hidden="true" />Enregistrer les rôles
                            </Button>
                        </form>
                        <ul v-else class="flex flex-wrap gap-2">
                            <li v-for="role in member.roles" :key="role.id">
                                <Badge :variant="role.system ? 'default' : 'secondary'">{{ role.label }}</Badge>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Permissions effectives</CardTitle>
                        <CardDescription>Union des rôles ci-dessus, dans cette compagnie uniquement.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p v-if="effectivePermissions.length === 0" class="text-sm text-muted-foreground">Aucune permission active.</p>
                        <dl v-else class="divide-y text-sm" data-testid="effective-permissions">
                            <div
                                v-for="row in effectivePermissions"
                                :key="row.resource"
                                class="flex flex-wrap items-baseline justify-between gap-2 py-2"
                            >
                                <dt class="font-medium">
                                    {{ row.label }}
                                    <span v-if="!row.available" class="ml-1 text-xs font-normal text-muted-foreground">(module à venir)</span>
                                </dt>
                                <dd class="text-muted-foreground">{{ row.actions.join(', ') }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>
            </div>

            <aside class="space-y-6">
                <Card v-if="editable && (can('members.update') || can('members.delete'))">
                    <CardHeader><CardTitle>Accès à la compagnie</CardTitle></CardHeader>
                    <CardContent class="grid gap-2">
                        <Button
                            v-if="member.status === 'active' && can('members.update')"
                            variant="outline"
                            data-testid="member-suspend"
                            @click="askStatus('suspended')"
                            ><Pause aria-hidden="true" />Suspendre</Button
                        >
                        <Button
                            v-if="member.status === 'suspended' && can('members.update')"
                            variant="outline"
                            data-testid="member-reactivate"
                            @click="askStatus('active')"
                            ><Play aria-hidden="true" />Réactiver</Button
                        >
                        <Button v-if="can('members.delete')" variant="destructive" data-testid="member-revoke" @click="askStatus('revoked')"
                            ><ShieldBan aria-hidden="true" />Révoquer l’accès</Button
                        >
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle>Informations</CardTitle></CardHeader>
                    <CardContent>
                        <dl class="grid gap-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Arrivée</dt>
                                <dd>{{ member.joined_at ? formatDate(member.joined_at, { dateStyle: 'medium' }) : '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Dernière activité</dt>
                                <dd>{{ member.last_active_at ? formatDate(member.last_active_at, { dateStyle: 'medium' }) : '—' }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <Card v-if="history !== null">
                    <CardHeader><CardTitle>Historique</CardTitle></CardHeader>
                    <CardContent>
                        <AuditList v-if="history.length" :entries="history" />
                        <p v-else class="text-sm text-muted-foreground">Aucun événement.</p>
                    </CardContent>
                </Card>
            </aside>
        </div>

        <Dialog v-model:open="statusDialog" :title="statusCopy[statusForm.status].title" :description="statusCopy[statusForm.status].description">
            <form class="grid gap-4" data-testid="status-form" @submit.prevent="submitStatus">
                <FormField
                    v-if="statusForm.status !== 'active'"
                    v-slot="{ id, describedBy, invalid }"
                    label="Motif"
                    :error="statusForm.errors.reason"
                    :required="statusForm.status === 'revoked'"
                >
                    <Input
                        :id="id"
                        v-model="statusForm.reason"
                        maxlength="255"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid || undefined"
                    />
                </FormField>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" @click="statusDialog = false">Annuler</Button>
                    <Button
                        type="submit"
                        :variant="statusForm.status === 'active' ? 'default' : 'destructive'"
                        :disabled="statusForm.processing"
                        data-testid="status-confirm"
                        >{{ statusCopy[statusForm.status].confirm }}</Button
                    >
                </div>
            </form>
        </Dialog>
    </AppLayout>
</template>
