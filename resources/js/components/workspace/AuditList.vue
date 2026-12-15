<script setup lang="ts">
import { formatDate, formatRelative } from '@/lib/format';
import type { AuditEntry } from '@/types/workspace';

defineProps<{ entries: AuditEntry[] }>();

/** Détails lisibles : on n'affiche que des valeurs simples (le journal est déjà assaini côté serveur). */
function details(entry: AuditEntry): string {
    const labels: Record<string, string> = { reason: 'Motif', role: 'Rôle', label: 'Nom', hours: 'Durée (h)', channel: 'Canal' };
    return Object.entries(entry.properties)
        .filter(([key, value]) => key in labels && value !== null && value !== '' && typeof value !== 'object')
        .map(([key, value]) => `${labels[key]} : ${String(value)}`)
        .join(' · ');
}
</script>

<template>
    <ol class="divide-y" data-testid="audit-list">
        <li v-for="entry in entries" :key="entry.id" class="flex gap-3 py-3">
            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary/60" aria-hidden="true" />
            <div class="min-w-0 flex-1">
                <p class="text-sm">
                    <span class="font-medium">{{ entry.label }}</span>
                    <span class="text-muted-foreground"> · {{ entry.actor }}</span>
                </p>
                <p v-if="details(entry)" class="text-xs text-muted-foreground">{{ details(entry) }}</p>
            </div>
            <time
                :datetime="entry.created_at"
                :title="formatDate(entry.created_at, { dateStyle: 'medium', timeStyle: 'short' })"
                class="shrink-0 text-xs text-muted-foreground"
            >
                {{ formatRelative(entry.created_at) }}
            </time>
        </li>
    </ol>
</template>
