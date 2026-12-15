<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import type { PageLinks, PageMeta } from '@/types/workspace';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';

defineProps<{ meta: PageMeta; links: PageLinks; noun?: string }>();
</script>

<template>
    <nav v-if="meta.last_page > 1" class="flex items-center justify-between gap-3 text-sm" aria-label="Pagination">
        <p class="text-muted-foreground">Page {{ meta.current_page }} sur {{ meta.last_page }} · {{ meta.total }} {{ noun ?? 'résultats' }}</p>
        <div class="flex gap-2">
            <Button v-if="links.prev" as-child variant="outline" size="sm"
                ><Link :href="links.prev" preserve-scroll><ChevronLeft aria-hidden="true" />Précédent</Link></Button
            >
            <Button v-if="links.next" as-child variant="outline" size="sm"
                ><Link :href="links.next" preserve-scroll>Suivant<ChevronRight aria-hidden="true" /></Link
            ></Button>
        </div>
    </nav>
</template>
