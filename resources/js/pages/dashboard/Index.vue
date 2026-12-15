<script setup lang="ts">
import AreaChart from '@/components/charts/AreaChart.vue';
import BarList from '@/components/charts/BarList.vue';
import RadialGauge from '@/components/charts/RadialGauge.vue';
import ActivityFeed from '@/components/dashboard/ActivityFeed.vue';
import DeparturesTable from '@/components/dashboard/DeparturesTable.vue';
import KpiCard from '@/components/dashboard/KpiCard.vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCompact, formatDate, formatMoney, formatNumber, formatPercent } from '@/lib/format';
import type { Activity, AgencySales, DashboardKpis, Departure, DemoContext, SalesPoint, TopRoute } from '@/types';
import { Deferred, usePage } from '@inertiajs/vue3';
import { Banknote, Bus, Gauge, Package, Route as RouteIcon, Ticket } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    demo: DemoContext;
    kpis: DashboardKpis;
    departures: Departure[];
    activities: Activity[];
    salesTrend?: SalesPoint[];
    salesByAgency?: AgencySales[];
    topRoutes?: TopRoute[];
}>();

const page = usePage();
const timezone = computed(() => page.props.app.timezone);
const company = computed(() => props.demo.companies.find((c) => c.slug === props.demo.filters.company));
const agency = computed(() => props.demo.agencies.find((a) => a.slug === props.demo.filters.agency));
const today = computed(() =>
    formatDate(props.demo.generated_at, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }, timezone.value),
);

const totalRevenue14d = computed(() => (props.salesTrend ?? []).reduce((sum, p) => sum + p.revenue, 0));
const shortDate = (iso: string) => formatDate(`${iso}T12:00:00`, { day: '2-digit', month: 'short' });
</script>

<template>
    <AppLayout title="Tableau de bord" :breadcrumbs="[{ title: 'Pilotage' }, { title: 'Tableau de bord' }]">
        <div class="mx-auto flex max-w-[1400px] flex-col gap-6">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight">Tableau de bord</h1>
                        <Badge variant="highlight" data-testid="demo-badge">Démonstration</Badge>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground first-letter:uppercase">
                        {{ today }} · {{ company?.name }} · {{ agency ? `${agency.name} (${agency.city})` : 'toutes les agences' }}
                    </p>
                </div>
            </div>

            <section aria-label="Indicateurs clés" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3 2xl:grid-cols-6">
                <KpiCard label="Voyages du jour" :value="formatNumber(kpis.trips)" :icon="Bus" tone="sky" hint="départs programmés" />
                <KpiCard
                    label="Billets vendus"
                    :value="formatNumber(kpis.tickets)"
                    :icon="Ticket"
                    tone="emerald"
                    :delta="kpis.tickets_delta"
                    hint="vs hier"
                />
                <KpiCard
                    class="col-span-2 sm:col-span-1"
                    label="Chiffre d'affaires"
                    :value="formatMoney(kpis.revenue)"
                    :icon="Banknote"
                    tone="orange"
                    :delta="kpis.revenue_delta"
                    hint="vs hier"
                />
                <KpiCard
                    label="Taux de remplissage"
                    :value="formatPercent(kpis.fill_rate)"
                    :icon="Gauge"
                    tone="violet"
                    hint="places vendues / offertes"
                >
                    <template #visual>
                        <RadialGauge :value="kpis.fill_rate" :size="36" :stroke="5" label="Taux de remplissage" />
                    </template>
                </KpiCard>
                <KpiCard
                    label="Bus disponibles"
                    :value="`${kpis.buses_available} / ${kpis.fleet_size}`"
                    :icon="Bus"
                    tone="slate"
                    hint="hors route et maintenance"
                />
                <KpiCard
                    label="Colis en transit"
                    :value="formatNumber(kpis.parcels_in_transit)"
                    :icon="Package"
                    tone="orange"
                    hint="en cours d'acheminement"
                />
            </section>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <Card class="xl:col-span-2" data-testid="sales-trend">
                    <CardHeader>
                        <div>
                            <CardTitle>Évolution des ventes</CardTitle>
                            <CardDescription>Chiffre d'affaires billetterie, 14 derniers jours</CardDescription>
                        </div>
                        <Deferred data="salesTrend">
                            <template #fallback><Skeleton class="h-10 w-28" /></template>
                            <div class="text-right">
                                <p class="text-lg font-bold tabular-nums">{{ formatCompact(totalRevenue14d) }} FCFA</p>
                                <p class="text-xs text-muted-foreground">sur la période</p>
                            </div>
                        </Deferred>
                    </CardHeader>
                    <CardContent>
                        <Deferred data="salesTrend">
                            <template #fallback><Skeleton class="h-[240px] w-full" data-testid="chart-skeleton" /></template>
                            <AreaChart
                                v-if="salesTrend?.length"
                                label="Chiffre d'affaires quotidien sur 14 jours"
                                :labels="salesTrend.map((p) => p.date)"
                                :values="salesTrend.map((p) => p.revenue)"
                                :format-label="shortDate"
                                data-testid="sales-chart"
                            />
                            <EmptyState v-else title="Aucune vente sur la période" />
                        </Deferred>
                    </CardContent>
                </Card>

                <Card data-testid="sales-by-agency">
                    <CardHeader>
                        <div>
                            <CardTitle>Ventes par agence</CardTitle>
                            <CardDescription>Chiffre d'affaires du jour</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <Deferred data="salesByAgency">
                            <template #fallback>
                                <div class="flex flex-col gap-5">
                                    <Skeleton v-for="i in 4" :key="i" class="h-8 w-full" />
                                </div>
                            </template>
                            <BarList
                                v-if="salesByAgency?.length"
                                :items="salesByAgency.map((a) => ({ key: a.agency, label: a.name, sublabel: a.city, value: a.revenue }))"
                                :format-value="(v: number) => `${formatCompact(v)} FCFA`"
                            />
                            <EmptyState v-else title="Aucune vente aujourd'hui" />
                        </Deferred>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <Card class="xl:col-span-2">
                    <CardHeader class="pb-4">
                        <div>
                            <CardTitle>Prochains départs</CardTitle>
                            <CardDescription>Départs programmés et en embarquement aujourd'hui</CardDescription>
                        </div>
                    </CardHeader>
                    <DeparturesTable :departures="departures" />
                </Card>

                <Card>
                    <CardHeader>
                        <div>
                            <CardTitle>Activités récentes</CardTitle>
                            <CardDescription>Ventes, départs et colis</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <ActivityFeed :items="activities" :timezone="timezone" />
                    </CardContent>
                </Card>
            </div>

            <Card data-testid="top-routes">
                <CardHeader>
                    <div>
                        <CardTitle>Lignes les plus fréquentées</CardTitle>
                        <CardDescription>Billets vendus sur les 7 derniers jours</CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <Deferred data="topRoutes">
                        <template #fallback>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                <Skeleton v-for="i in 5" :key="i" class="h-24" />
                            </div>
                        </template>
                        <ol v-if="topRoutes?.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <li v-for="(route, index) in topRoutes" :key="route.route" class="rounded-lg border bg-muted/30 p-4">
                                <div class="flex items-center justify-between">
                                    <span
                                        class="flex size-6 items-center justify-center rounded-full bg-night text-[11px] font-bold text-white dark:bg-primary dark:text-primary-foreground"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                    <RouteIcon class="size-4 text-muted-foreground" aria-hidden="true" />
                                </div>
                                <p class="mt-3 text-sm font-semibold">{{ route.origin }} → {{ route.destination }}</p>
                                <p class="mt-1 text-xs text-muted-foreground tabular-nums">
                                    {{ formatNumber(route.tickets) }} billets · {{ route.trips }} voyages · {{ formatPercent(route.fill_rate) }}
                                </p>
                            </li>
                        </ol>
                        <EmptyState v-else title="Pas encore de données" />
                    </Deferred>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
