<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { applyUpdate, updateAvailable } from '@/lib/pwa';
import { useOnline } from '@vueuse/core';
import { RefreshCw, WifiOff } from '@lucide/vue';

/** Bandeaux d'état : hors connexion, nouvelle version disponible. */
const online = useOnline();
</script>

<template>
    <div aria-live="polite">
        <div v-if="!online" class="flex items-center gap-2 bg-night px-4 py-2 text-sm text-white" role="status" data-testid="offline-banner">
            <WifiOff class="size-4 shrink-0 text-orange-brand" aria-hidden="true" />
            <span>Hors connexion. Les informations affichées peuvent ne plus être à jour ; les enregistrements reprendront au retour du réseau.</span>
        </div>
        <div
            v-if="updateAvailable"
            class="flex flex-wrap items-center gap-2 border-b bg-primary/10 px-4 py-2 text-sm"
            role="status"
            data-testid="update-banner"
        >
            <span class="flex-1">Une nouvelle version de TRANSPRO est disponible.</span>
            <Button size="sm" @click="applyUpdate"><RefreshCw aria-hidden="true" />Mettre à jour</Button>
        </div>
    </div>
</template>
