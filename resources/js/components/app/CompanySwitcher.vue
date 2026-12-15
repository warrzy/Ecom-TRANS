<script setup lang="ts">
import type { SharedProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Building2, Check, ChevronsUpDown, LifeBuoy, List } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed } from 'vue';

/** Sélecteur de compagnie active (affiché dès qu'un compte appartient à une compagnie). */
const page = usePage<SharedProps>();
const tenancy = computed(() => page.props.tenancy);
const active = computed(() => tenancy.value?.active ?? null);

function activate(uuid: string): void {
    if (uuid !== active.value?.uuid) {
        router.post(`/compagnies/${uuid}/activer`, {}, { preserveScroll: false });
    }
}

const item = 'flex w-full cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm outline-none select-none data-highlighted:bg-muted';
</script>

<template>
    <DropdownMenuRoot v-if="tenancy && tenancy.companies.length > 0">
        <DropdownMenuTrigger
            class="flex h-9 max-w-[12rem] min-w-0 items-center gap-2 rounded-lg border bg-card px-2.5 text-sm shadow-xs outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring sm:max-w-[16rem]"
            data-testid="company-switcher"
        >
            <Building2 class="size-4 shrink-0 text-primary" aria-hidden="true" />
            <span class="truncate font-medium">{{ active?.name ?? 'Choisir une compagnie' }}</span>
            <span class="sr-only"> — changer de compagnie</span>
            <ChevronsUpDown class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="8"
                class="z-50 w-72 rounded-lg border bg-popover p-1 text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0"
            >
                <DropdownMenuLabel class="px-2 py-1.5 text-xs font-medium text-muted-foreground">Mes compagnies</DropdownMenuLabel>
                <DropdownMenuItem
                    v-for="company in tenancy.companies"
                    :key="company.uuid"
                    :class="item"
                    :data-testid="`company-option-${company.uuid}`"
                    @select="activate(company.uuid)"
                >
                    <LifeBuoy v-if="company.support" class="size-4 shrink-0 text-highlight" aria-hidden="true" />
                    <Building2 v-else class="size-4 shrink-0 opacity-70" aria-hidden="true" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{ company.name }}</span>
                        <span class="block truncate text-xs text-muted-foreground">{{
                            company.support ? 'Accès support temporaire' : company.role
                        }}</span>
                    </span>
                    <Check v-if="company.uuid === active?.uuid" class="size-4 text-primary" aria-label="Compagnie active" />
                </DropdownMenuItem>
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuItem as-child>
                    <Link href="/compagnies" :class="item"><List class="size-4 opacity-70" aria-hidden="true" />Toutes mes compagnies</Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
