<script setup lang="ts">
import MemberAvatar from '@/components/app/MemberAvatar.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import InviteDialog from '@/components/workspace/InviteDialog.vue';
import Pager from '@/components/workspace/Pager.vue';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { memberStatusVariant } from '@/lib/members';
import type { Member, Option, PageLinks, PageMeta } from '@/types/workspace';
import { Head, Link, router } from '@inertiajs/vue3';
import { createColumnHelper, FlexRender, tableFeatures, useTable } from '@tanstack/vue-table';
import { watchDebounced } from '@vueuse/core';
import { ChevronRight, UserPlus, Users } from '@lucide/vue';
import { computed, h, reactive, ref } from 'vue';

const props = defineProps<{
    filters: { q: string; role: string; status: string };
    members: { data: Member[]; meta: PageMeta; links: PageLinks };
    roles: (Option & { system: boolean })[];
    statuses: Option[];
    invitable: Option[];
    smsAvailable: boolean;
}>();

const { can } = usePermissions();
const inviting = ref(false);
const filters = reactive({ ...props.filters });

watchDebounced(
    filters,
    () =>
        router.get('/app/collaborateurs', { ...filters }, { preserveState: true, preserveScroll: true, replace: true, only: ['members', 'filters'] }),
    { debounce: 300, deep: true },
);

const hasFilters = computed(() => Boolean(filters.q || filters.role || filters.status));
function resetFilters(): void {
    Object.assign(filters, { q: '', role: '', status: '' });
}

// Tableau desktop (TanStack Table v9, données paginées par le serveur).
const features = tableFeatures({});
const column = createColumnHelper<typeof features, Member>();
const columns = column.columns([
    column.accessor('name', {
        header: 'Collaborateur',
        cell: (info) =>
            h('div', { class: 'flex items-center gap-3' }, [
                h(MemberAvatar, { name: info.row.original.name, initials: info.row.original.initials, avatarUrl: info.row.original.avatar_url }),
                h('div', { class: 'min-w-0' }, [
                    h(Link, { href: `/app/collaborateurs/${info.row.original.id}`, class: 'font-medium hover:underline' }, () => info.getValue()),
                    h('p', { class: 'truncate text-xs text-muted-foreground' }, info.row.original.email ?? info.row.original.phone ?? ''),
                ]),
            ]),
    }),
    column.accessor('function', {
        header: 'Fonction et rôles',
        cell: (info) =>
            h('div', { class: 'flex flex-wrap gap-1' }, [
                h('span', { class: 'mr-1 font-medium' }, info.getValue()),
                ...info.row.original.roles.filter((r) => !r.system).map((r) => h(Badge, { variant: 'secondary' }, () => r.label)),
            ]),
    }),
    column.accessor('status_label', {
        header: 'Statut',
        cell: (info) => h(Badge, { variant: memberStatusVariant[info.row.original.status] }, () => info.getValue()),
    }),
    column.accessor('joined_at', {
        header: 'Arrivée',
        cell: (info) =>
            h(
                'span',
                { class: 'whitespace-nowrap text-muted-foreground' },
                info.getValue() ? formatDate(info.getValue() as string, { day: 'numeric', month: 'short', year: 'numeric' }) : '—',
            ),
    }),
]);
const data = computed(() => props.members.data);
const table = useTable({ features, columns, data });
</script>

<template>
    <Head title="Collaborateurs" />
    <AppLayout title="Collaborateurs" :breadcrumbs="[{ title: 'Ma compagnie', href: '/app' }, { title: 'Collaborateurs' }]">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Collaborateurs</h1>
                    <p class="mt-1 text-sm text-muted-foreground">{{ members.meta.total }} collaborateur{{ members.meta.total > 1 ? 's' : '' }}</p>
                </div>
                <Button v-if="can('members.create')" data-testid="invite-open" @click="inviting = true"
                    ><UserPlus aria-hidden="true" />Inviter</Button
                >
            </div>

            <div class="grid gap-2 sm:grid-cols-[1fr_13rem_11rem]" role="search">
                <Input
                    v-model="filters.q"
                    type="search"
                    placeholder="Nom, e-mail ou téléphone"
                    aria-label="Rechercher un collaborateur"
                    data-testid="members-search"
                />
                <NativeSelect
                    v-model="filters.role"
                    label="Filtrer par rôle"
                    :options="roles"
                    placeholder="Tous les rôles"
                    data-testid="members-role"
                />
                <NativeSelect
                    v-model="filters.status"
                    label="Filtrer par statut"
                    :options="statuses"
                    placeholder="Tous les statuts"
                    data-testid="members-status"
                />
            </div>

            <EmptyState
                v-if="members.data.length === 0"
                :icon="Users"
                :title="hasFilters ? 'Aucun collaborateur ne correspond' : 'Aucun collaborateur'"
                :description="hasFilters ? 'Modifiez la recherche ou les filtres.' : 'Invitez votre équipe pour commencer.'"
                data-testid="members-empty"
            >
                <Button v-if="hasFilters" variant="outline" size="sm" @click="resetFilters">Réinitialiser les filtres</Button>
            </EmptyState>

            <template v-else>
                <!-- Desktop : tableau -->
                <div class="hidden overflow-hidden rounded-xl border bg-card md:block">
                    <table class="w-full text-sm" data-testid="members-table">
                        <thead>
                            <tr v-for="group in table.getHeaderGroups()" :key="group.id" class="border-b bg-muted/40">
                                <th
                                    v-for="header in group.headers"
                                    :key="header.id"
                                    scope="col"
                                    class="px-4 py-2.5 text-left text-xs font-medium text-muted-foreground"
                                >
                                    <FlexRender :header="header" />
                                </th>
                                <th scope="col"><span class="sr-only">Ouvrir</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in table.getRowModel().rows"
                                :key="row.id"
                                class="border-b last:border-0 hover:bg-muted/30"
                                data-testid="member-row"
                            >
                                <td v-for="cell in row.getAllCells()" :key="cell.id" class="px-4 py-3 align-middle"><FlexRender :cell="cell" /></td>
                                <td class="pr-3 text-right">
                                    <Link
                                        :href="`/app/collaborateurs/${row.original.id}`"
                                        class="inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted"
                                        :aria-label="`Ouvrir la fiche de ${row.original.name}`"
                                        ><ChevronRight class="size-4" aria-hidden="true"
                                    /></Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile et tablette portrait : cartes -->
                <ul class="space-y-2 md:hidden" data-testid="members-cards">
                    <li v-for="m in members.data" :key="m.id">
                        <Link
                            :href="`/app/collaborateurs/${m.id}`"
                            class="flex items-center gap-3 rounded-xl border bg-card p-3.5 active:bg-muted"
                            data-testid="member-card"
                        >
                            <MemberAvatar :name="m.name" :initials="m.initials" :avatar-url="m.avatar_url" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ m.name }}</p>
                                <p class="truncate text-xs text-muted-foreground">{{ m.function }}</p>
                            </div>
                            <Badge :variant="memberStatusVariant[m.status]">{{ m.status_label }}</Badge>
                            <ChevronRight class="size-4 text-muted-foreground" aria-hidden="true" />
                        </Link>
                    </li>
                </ul>

                <Pager :meta="members.meta" :links="members.links" noun="collaborateurs" />
            </template>
        </div>

        <InviteDialog v-if="can('members.create')" v-model:open="inviting" :roles="invitable" :sms-available="smsAvailable" />
    </AppLayout>
</template>
