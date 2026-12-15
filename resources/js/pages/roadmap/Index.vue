<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardContent from '@/components/ui/CardContent.vue';
import CardDescription from '@/components/ui/CardDescription.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import CardTitle from '@/components/ui/CardTitle.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { Loop, LoopStatus } from '@/types';
import { CheckCircle2, CircleDashed, CircleSlash, Loader } from '@lucide/vue';
import { computed, type Component } from 'vue';

const props = defineProps<{ loops: Loop[]; modules: { active: string[]; planned: string[] } }>();

const statusMeta: Record<LoopStatus, { label: string; variant: 'default' | 'secondary' | 'highlight' | 'destructive'; icon: Component }> = {
    done: { label: 'Validée', variant: 'default', icon: CheckCircle2 },
    in_progress: { label: 'En cours', variant: 'highlight', icon: Loader },
    planned: { label: 'Planifiée', variant: 'secondary', icon: CircleDashed },
    blocked: { label: 'Bloquée', variant: 'destructive', icon: CircleSlash },
};

const done = computed(() => props.loops.filter((l) => l.status === 'done').length);
const progress = computed(() => Math.round((done.value / Math.max(1, props.loops.length)) * 100));
</script>

<template>
    <AppLayout title="Feuille de route" :breadcrumbs="[{ title: 'Plateforme' }, { title: 'Feuille de route' }]">
        <div class="mx-auto flex max-w-5xl flex-col gap-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Feuille de route</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ loops.length }} loops de développement · {{ done }} validée{{ done > 1 ? 's' : '' }} ({{ progress }} %)
                </p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted">
                    <div class="h-full rounded-full bg-primary" :style="{ width: `${progress}%` }" />
                </div>
            </div>

            <Card>
                <ol class="divide-y" data-testid="loops">
                    <li v-for="loop in loops" :key="loop.id" class="flex items-center gap-4 px-5 py-3.5">
                        <component
                            :is="statusMeta[loop.status].icon"
                            :class="
                                cn(
                                    'size-5 shrink-0',
                                    loop.status === 'done'
                                        ? 'text-primary'
                                        : loop.status === 'in_progress'
                                          ? 'text-highlight'
                                          : 'text-muted-foreground',
                                )
                            "
                            aria-hidden="true"
                        />
                        <span class="w-16 shrink-0 font-mono text-xs text-muted-foreground">LOOP {{ loop.id }}</span>
                        <span class="flex-1 text-sm font-medium">{{ loop.title }}</span>
                        <Badge :variant="statusMeta[loop.status].variant">{{ statusMeta[loop.status].label }}</Badge>
                    </li>
                </ol>
            </Card>

            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Modules de l'architecture</CardTitle>
                        <CardDescription
                            >Monolithe modulaire : app/Modules/*. Un module devient actif lorsqu'il possède un fournisseur de
                            services.</CardDescription
                        >
                    </div>
                </CardHeader>
                <CardContent class="flex flex-col gap-4">
                    <div>
                        <p class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Actifs</p>
                        <div class="flex flex-wrap gap-2">
                            <Badge v-for="name in ['Core', ...modules.active]" :key="name">{{ name }}</Badge>
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Planifiés</p>
                        <div class="flex flex-wrap gap-2">
                            <Badge v-for="name in modules.planned" :key="name" variant="outline">{{ name }}</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
