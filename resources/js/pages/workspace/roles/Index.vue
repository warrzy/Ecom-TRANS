<script setup lang="ts">
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import Dialog from '@/components/ui/Dialog.vue';
import FormField from '@/components/ui/FormField.vue';
import Input from '@/components/ui/Input.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { CatalogResource, RoleItem } from '@/types/workspace';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Lock, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{ roles: RoleItem[]; catalog: CatalogResource[]; delegable: string[] }>();

const { can } = usePermissions();
const selectedId = ref<number>(props.roles[0]?.id ?? 0);
const selected = computed(() => props.roles.find((r) => r.id === selectedId.value) ?? props.roles[0]);
const delegable = computed(() => new Set(props.delegable));
const groups = computed(() =>
    [...new Set(props.catalog.map((c) => c.group))].map((group) => ({ group, resources: props.catalog.filter((c) => c.group === group) })),
);
const actionColumns = ['view', 'create', 'update', 'delete', 'validate', 'cancel', 'export', 'print', 'refund', 'administer'] as const;
const actionShort: Record<string, string> = {
    view: 'Cons.',
    create: 'Créer',
    update: 'Modif.',
    delete: 'Suppr.',
    validate: 'Valider',
    cancel: 'Annuler',
    export: 'Export.',
    print: 'Impr.',
    refund: 'Remb.',
    administer: 'Admin.',
};

// Éditeur de rôle personnalisé : matrice interactive.
const editing = ref(false);
const editingRole = ref<RoleItem | null>(null);
const form = useForm<{ label: string; description: string; permissions: string[] }>({ label: '', description: '', permissions: [] });

function openEditor(role: RoleItem | null): void {
    editingRole.value = role;
    form.clearErrors();
    form.label = role?.label ?? '';
    form.description = role?.description ?? '';
    form.permissions = role ? [...role.permissions] : [];
    editing.value = true;
}
function toggle(permission: string): void {
    form.permissions = form.permissions.includes(permission) ? form.permissions.filter((p) => p !== permission) : [...form.permissions, permission];
}
function toggleResource(resource: CatalogResource): void {
    const all = resource.actions.map((a) => a.permission).filter((p) => delegable.value.has(p));
    const allOn = all.every((p) => form.permissions.includes(p));
    form.permissions = allOn ? form.permissions.filter((p) => !all.includes(p)) : [...new Set([...form.permissions, ...all])];
}
function save(): void {
    const options = { preserveScroll: true, onSuccess: () => (editing.value = false) };
    if (editingRole.value) form.put(`/app/roles/${editingRole.value.id}`, options);
    else form.post('/app/roles', options);
}

const toDelete = ref<RoleItem | null>(null);
const deleteOpen = computed({ get: () => toDelete.value !== null, set: (v: boolean) => (v ? null : (toDelete.value = null)) });
function destroy(): void {
    if (toDelete.value) router.delete(`/app/roles/${toDelete.value.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Rôles et permissions" />
    <AppLayout title="Rôles et permissions" :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Rôles et permissions' }]">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Rôles et permissions</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Les rôles système sont fixes ; créez des rôles personnalisés pour un périmètre sur mesure.
                    </p>
                </div>
                <Button v-if="can('roles.create')" data-testid="role-create" @click="openEditor(null)"
                    ><Plus aria-hidden="true" />Nouveau rôle</Button
                >
            </div>

            <div class="grid gap-5 lg:grid-cols-[18rem_1fr]">
                <nav aria-label="Rôles" class="rounded-xl border bg-card p-2 lg:max-h-[70vh] lg:overflow-y-auto">
                    <ul class="grid gap-0.5" data-testid="roles-list">
                        <li v-for="role in roles" :key="role.id">
                            <button
                                type="button"
                                :aria-current="role.id === selected?.id ? 'true' : undefined"
                                :class="
                                    cn(
                                        'flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm',
                                        role.id === selected?.id ? 'bg-primary/10 font-medium text-primary' : 'hover:bg-muted',
                                    )
                                "
                                @click="selectedId = role.id"
                            >
                                <Lock v-if="role.system" class="size-3.5 shrink-0 opacity-60" aria-label="Rôle système" />
                                <span class="min-w-0 flex-1 truncate">{{ role.label }}</span>
                                <span class="text-xs text-muted-foreground tabular-nums">{{ role.members }}</span>
                            </button>
                        </li>
                    </ul>
                </nav>

                <section v-if="selected" class="min-w-0 rounded-xl border bg-card" data-testid="role-detail">
                    <header class="flex flex-wrap items-center gap-3 border-b p-4">
                        <div class="min-w-0 flex-1">
                            <h2 class="flex items-center gap-2 font-semibold">
                                {{ selected.label }}
                                <Badge :variant="selected.system ? 'secondary' : 'info'">{{ selected.system ? 'Système' : 'Personnalisé' }}</Badge>
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ selected.description ?? `${selected.permissions.length} permissions · ${selected.members} collaborateur(s)` }}
                            </p>
                        </div>
                        <template v-if="!selected.system">
                            <Button v-if="can('roles.update')" variant="outline" size="sm" @click="openEditor(selected)"
                                ><Pencil aria-hidden="true" />Modifier</Button
                            >
                            <Button
                                v-if="can('roles.delete')"
                                variant="ghost"
                                size="sm"
                                :aria-label="`Supprimer ${selected.label}`"
                                @click="toDelete = selected"
                                ><Trash2 aria-hidden="true"
                            /></Button>
                        </template>
                    </header>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" data-testid="permission-matrix">
                            <caption class="sr-only">
                                Permissions du rôle
                                {{
                                    selected.label
                                }}
                            </caption>
                            <thead>
                                <tr class="border-b bg-muted/40">
                                    <th scope="col" class="px-4 py-2 text-left text-xs font-medium text-muted-foreground">Ressource</th>
                                    <th
                                        v-for="a in actionColumns"
                                        :key="a"
                                        scope="col"
                                        class="px-1.5 py-2 text-center text-[11px] font-medium text-muted-foreground"
                                    >
                                        {{ actionShort[a] }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody v-for="g in groups" :key="g.group">
                                <tr>
                                    <th
                                        :colspan="actionColumns.length + 1"
                                        scope="rowgroup"
                                        class="bg-muted/20 px-4 py-1.5 text-left text-xs font-semibold tracking-wide uppercase"
                                    >
                                        {{ g.group }}
                                    </th>
                                </tr>
                                <tr v-for="res in g.resources" :key="res.resource" class="border-t">
                                    <th scope="row" class="px-4 py-2 text-left font-normal whitespace-nowrap">
                                        {{ res.label }}<span v-if="!res.available" class="ml-1 text-xs text-muted-foreground">(à venir)</span>
                                    </th>
                                    <td v-for="a in actionColumns" :key="a" class="px-1.5 py-2 text-center">
                                        <template v-if="res.actions.some((x) => x.action === a)">
                                            <Check
                                                v-if="selected.permissions.includes(`${res.resource}.${a}`)"
                                                class="mx-auto size-4 text-primary"
                                                aria-label="Autorisé"
                                            />
                                            <span v-else class="mx-auto block size-1.5 rounded-full bg-border" aria-label="Non autorisé" />
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <Dialog v-model:open="editing" :title="editingRole ? `Modifier « ${editingRole.label} »` : 'Nouveau rôle personnalisé'" size="xl">
            <form class="space-y-5" data-testid="role-form" @submit.prevent="save">
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField v-slot="{ id, describedBy, invalid }" label="Nom du rôle" :error="form.errors.label" required>
                        <Input
                            :id="id"
                            v-model="form.label"
                            maxlength="60"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            data-testid="role-label"
                        />
                    </FormField>
                    <FormField v-slot="{ id }" label="Description" :error="form.errors.description">
                        <Input :id="id" v-model="form.description" maxlength="255" />
                    </FormField>
                </div>
                <Alert v-if="delegable.size < catalog.reduce((n, c) => n + c.actions.length, 0)" tone="info">
                    Les cases grisées correspondent à des permissions que vous ne possédez pas : vous ne pouvez pas les déléguer.
                </Alert>
                <p v-if="form.errors.permissions" class="text-xs font-medium text-destructive" role="alert">{{ form.errors.permissions }}</p>
                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-sm">
                        <caption class="sr-only">
                            Matrice des permissions du rôle
                        </caption>
                        <thead>
                            <tr class="border-b bg-muted/40">
                                <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-muted-foreground">Ressource</th>
                                <th
                                    v-for="a in actionColumns"
                                    :key="a"
                                    scope="col"
                                    class="px-1 py-2 text-center text-[11px] font-medium text-muted-foreground"
                                >
                                    {{ actionShort[a] }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="res in catalog" :key="res.resource" class="border-t">
                                <th scope="row" class="px-3 py-1.5 text-left font-normal whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="hover:underline"
                                        :aria-label="`Tout cocher ou décocher : ${res.label}`"
                                        @click="toggleResource(res)"
                                    >
                                        {{ res.label }}
                                    </button>
                                </th>
                                <td v-for="a in actionColumns" :key="a" class="px-1 py-1.5 text-center">
                                    <input
                                        v-if="res.actions.some((x) => x.action === a)"
                                        type="checkbox"
                                        class="size-5 cursor-pointer accent-[var(--primary)] disabled:cursor-not-allowed disabled:opacity-30"
                                        :checked="form.permissions.includes(`${res.resource}.${a}`)"
                                        :disabled="!delegable.has(`${res.resource}.${a}`)"
                                        :aria-label="`${res.actions.find((x) => x.action === a)?.label} — ${res.label}`"
                                        :data-permission="`${res.resource}.${a}`"
                                        @change="toggle(`${res.resource}.${a}`)"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-muted-foreground">{{ form.permissions.length }} permission(s) sélectionnée(s)</p>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <Button type="button" variant="outline" @click="editing = false">Annuler</Button>
                        <Button type="submit" :disabled="form.processing" data-testid="role-save">Enregistrer le rôle</Button>
                    </div>
                </div>
            </form>
        </Dialog>

        <ConfirmDialog
            v-model:open="deleteOpen"
            :title="`Supprimer le rôle « ${toDelete?.label} » ?`"
            description="Un rôle encore attribué ne peut pas être supprimé : retirez-le d’abord des collaborateurs concernés."
            confirm-label="Supprimer"
            destructive
            @confirm="destroy"
        />
    </AppLayout>
</template>
