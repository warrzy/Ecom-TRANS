<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { useNotifications } from '@/composables/useNotifications';
import { formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Bell, BellOff, CheckCheck } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

const { items, unread, markRead, markAllRead } = useNotifications();
const confirmOpen = ref(false);

const toneClass = { info: 'bg-info', success: 'bg-success', warning: 'bg-warning' } as const;

function confirmMarkAll(): void {
    markAllRead();
    toast.success('Toutes les notifications sont marquées comme lues.');
}
</script>

<template>
    <PopoverRoot>
        <PopoverTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="unread > 0 ? `${unread} notification${unread > 1 ? 's' : ''} non lue${unread > 1 ? 's' : ''}` : 'Notifications'"
                data-testid="notifications-trigger"
            >
                <Bell aria-hidden="true" />
                <span
                    v-if="unread > 0"
                    class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full bg-highlight text-[10px] font-bold text-highlight-foreground"
                    data-testid="notifications-count"
                >
                    {{ unread }}
                </span>
            </Button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="8"
                data-testid="notifications-panel"
                class="z-50 w-[min(22rem,calc(100vw-1.5rem))] rounded-xl border bg-popover text-popover-foreground shadow-xl data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
            >
                <div class="flex items-center justify-between gap-2 border-b px-4 py-3">
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-semibold">Notifications</p>
                        <Badge variant="highlight">Démo</Badge>
                    </div>
                    <Button variant="ghost" size="sm" :disabled="unread === 0" data-testid="notifications-mark-all" @click="confirmOpen = true">
                        <CheckCheck aria-hidden="true" />
                        Tout lire
                    </Button>
                </div>
                <ul v-if="items.length" class="max-h-80 divide-y overflow-y-auto">
                    <li v-for="item in items" :key="item.id">
                        <button
                            type="button"
                            class="flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/60"
                            @click="markRead(item.id)"
                        >
                            <span
                                :class="cn('mt-1.5 size-2 shrink-0 rounded-full', item.read ? 'bg-transparent' : toneClass[item.tone])"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1">
                                <span :class="cn('block text-sm', item.read ? 'text-muted-foreground' : 'font-medium')">{{ item.title }}</span>
                                <span class="mt-0.5 block text-xs text-muted-foreground">{{ item.body }}</span>
                                <span class="mt-1 block text-[11px] text-muted-foreground/80">{{ formatRelative(item.at) }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
                <EmptyState v-else :icon="BellOff" title="Aucune notification" description="Vous êtes à jour." />
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>

    <ConfirmDialog
        v-model:open="confirmOpen"
        title="Marquer toutes les notifications comme lues ?"
        description="Les notifications resteront consultables dans la liste, mais ne seront plus signalées comme nouvelles."
        confirm-label="Tout marquer comme lu"
        @confirm="confirmMarkAll"
    />
</template>
