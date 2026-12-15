<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Input from '@/components/ui/Input.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import { departureStatuses, fillRate } from '@/lib/departures';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Departure, DepartureStatus } from '@/types';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, SearchX } from '@lucide/vue';
import {
    columnFilteringFeature,
    createColumnHelper,
    createFilteredRowModel,
    createPaginatedRowModel,
    createSortedRowModel,
    filterFn_equalsString,
    FlexRender,
    globalFilteringFeature,
    rowPaginationFeature,
    rowSortingFeature,
    sortFn_alphanumeric,
    sortFn_basic,
    tableFeatures,
    useTable,
    type ColumnFiltersState,
    type FilterFn,
    type SortingState,
    type Updater,
} from '@tanstack/vue-table';
import { computed, h, ref } from 'vue';

const props = withDefaults(defineProps<{ departures: Departure[]; pageSize?: number }>(), { pageSize: 8 });

const search = ref('');
const status = ref('');
const sorting = ref<SortingState>([{ id: 'time', desc: false }]);

// Fonctionnalités explicites (tree-shaking TanStack Table v9) : tri, filtres, pagination.
const features = tableFeatures({
    rowSortingFeature,
    sortedRowModel: createSortedRowModel(),
    sortFns: { alphanumeric: sortFn_alphanumeric, basic: sortFn_basic },
    columnFilteringFeature,
    globalFilteringFeature,
    filteredRowModel: createFilteredRowModel(),
    filterFns: { equalsString: filterFn_equalsString },
    rowPaginationFeature,
    paginatedRowModel: createPaginatedRowModel(),
});

const column = createColumnHelper<typeof features, Departure>();

const columns = column.columns([
    column.accessor('time', { header: 'Heure', cell: (info) => h('span', { class: 'font-semibold tabular-nums' }, info.getValue()) }),
    column.accessor((row) => `${row.origin} → ${row.destination}`, {
        id: 'route',
        header: 'Ligne',
        cell: (info) =>
            h('div', { class: 'min-w-44' }, [
                h('p', { class: 'font-medium whitespace-nowrap' }, info.getValue()),
                h('p', { class: 'text-xs whitespace-nowrap text-muted-foreground' }, [
                    `${info.row.original.agency_name} · ${info.row.original.distance_km} km · `,
                    h('span', { class: 'font-mono' }, info.row.original.bus),
                ]),
            ]),
    }),
    column.accessor((row) => fillRate(row.booked, row.capacity), {
        id: 'fill',
        header: 'Remplissage',
        cell: (info) => {
            const rate = info.getValue();
            return h('div', { class: 'flex min-w-28 items-center gap-2' }, [
                h('div', { class: 'h-1.5 w-16 overflow-hidden rounded-full bg-muted' }, [
                    h('div', {
                        class: cn('h-full rounded-full', rate >= 80 ? 'bg-success' : rate >= 60 ? 'bg-warning' : 'bg-destructive'),
                        style: { width: `${rate}%` },
                    }),
                ]),
                h('span', { class: 'text-xs tabular-nums text-muted-foreground' }, `${info.row.original.booked}/${info.row.original.capacity}`),
            ]);
        },
    }),
    column.accessor('fare', {
        header: 'Tarif',
        cell: (info) => h('span', { class: 'whitespace-nowrap tabular-nums' }, formatMoney(info.getValue())),
    }),
    column.accessor('status', {
        header: 'Statut',
        filterFn: 'equalsString',
        cell: (info) => {
            const meta = departureStatuses[info.getValue() as DepartureStatus];
            return h(Badge, { variant: meta.variant }, () => meta.label);
        },
    }),
]);

const columnFilters = computed<ColumnFiltersState>(() => (status.value ? [{ id: 'status', value: status.value }] : []));
const data = computed(() => props.departures);
const state = computed(() => ({ sorting: sorting.value, globalFilter: search.value, columnFilters: columnFilters.value }));

/** Recherche plein texte sur ville, agence, bus et heure. */
const searchDeparture: FilterFn<typeof features, Departure> = (row, _columnId, value: string) => {
    const needle = value.toLowerCase().trim();
    if (!needle) return true;
    const d = row.original;
    return [d.origin, d.destination, d.bus, d.agency_name, d.time].some((field) => field.toLowerCase().includes(needle));
};

const table = useTable({
    features,
    columns,
    data,
    state,
    initialState: { pagination: { pageIndex: 0, pageSize: props.pageSize } },
    onSortingChange: (updater: Updater<SortingState>) => {
        sorting.value = typeof updater === 'function' ? updater(sorting.value) : updater;
    },
    globalFilterFn: searchDeparture,
    getColumnCanGlobalFilter: () => true,
    autoResetPageIndex: true,
});

const pageIndex = computed(() => table.atoms.pagination.get().pageIndex);

const statusOptions = Object.entries(departureStatuses)
    .filter(([key]) => key === 'programme' || key === 'embarquement')
    .map(([value, meta]) => ({ value, label: meta.label }));

const filteredCount = computed(() => table.getFilteredRowModel().rows.length);
const pageCount = computed(() => table.getPageCount());

function resetFilters(): void {
    search.value = '';
    status.value = '';
}
</script>

<template>
    <div data-testid="departures-table">
        <div class="flex flex-col gap-2 px-5 pb-4 sm:flex-row">
            <Input
                v-model="search"
                type="search"
                placeholder="Filtrer par ville, bus, agence…"
                aria-label="Filtrer les départs"
                class="sm:max-w-xs"
                data-testid="departures-search"
            />
            <NativeSelect v-model="status" label="Filtrer par statut" :options="statusOptions" placeholder="Tous les statuts" class="sm:w-48" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id" class="border-y bg-muted/40">
                        <th
                            v-for="header in headerGroup.headers"
                            :key="header.id"
                            scope="col"
                            class="px-3 py-2.5 text-left text-xs font-medium whitespace-nowrap text-muted-foreground first:pl-5 last:pr-5"
                            :aria-sort="
                                header.column.getIsSorted() === 'asc' ? 'ascending' : header.column.getIsSorted() === 'desc' ? 'descending' : 'none'
                            "
                        >
                            <button
                                type="button"
                                class="-mx-1 inline-flex items-center gap-1 rounded px-1 hover:text-foreground"
                                @click="header.column.toggleSorting()"
                            >
                                <FlexRender :header="header" />
                                <ArrowUp v-if="header.column.getIsSorted() === 'asc'" class="size-3" aria-hidden="true" />
                                <ArrowDown v-else-if="header.column.getIsSorted() === 'desc'" class="size-3" aria-hidden="true" />
                                <ArrowUpDown v-else class="size-3 opacity-40" aria-hidden="true" />
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in table.getRowModel().rows"
                        :key="row.id"
                        class="border-b transition-colors last:border-0 hover:bg-muted/30"
                        data-testid="departure-row"
                    >
                        <td v-for="cell in row.getAllCells()" :key="cell.id" class="px-3 py-3 align-middle first:pl-5 last:pr-5">
                            <FlexRender :cell="cell" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState
            v-if="filteredCount === 0"
            :icon="SearchX"
            :title="departures.length === 0 ? 'Plus aucun départ aujourd\'hui' : 'Aucun départ ne correspond'"
            :description="departures.length === 0 ? 'Tous les départs du jour sont partis.' : 'Modifiez la recherche ou le statut.'"
            data-testid="departures-empty"
        >
            <Button v-if="departures.length > 0" variant="outline" size="sm" @click="resetFilters">Réinitialiser les filtres</Button>
        </EmptyState>

        <div v-if="filteredCount > 0" class="flex items-center justify-between gap-3 border-t px-5 py-3 text-xs text-muted-foreground">
            <span data-testid="departures-count">{{ filteredCount }} départ{{ filteredCount > 1 ? 's' : '' }}</span>
            <div class="flex items-center gap-2">
                <span class="tabular-nums">Page {{ pageIndex + 1 }} / {{ pageCount }}</span>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="!table.getCanPreviousPage()"
                    aria-label="Page précédente"
                    @click="table.previousPage()"
                >
                    <ChevronLeft aria-hidden="true" />
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="!table.getCanNextPage()"
                    aria-label="Page suivante"
                    data-testid="departures-next"
                    @click="table.nextPage()"
                >
                    <ChevronRight aria-hidden="true" />
                </Button>
            </div>
        </div>
    </div>
</template>
