import { computed, ref } from 'vue';

export interface AppNotification {
    id: string;
    title: string;
    body: string;
    at: string;
    read: boolean;
    tone: 'info' | 'success' | 'warning';
}

function minutesAgo(minutes: number): string {
    return new Date(Date.now() - minutes * 60_000).toISOString();
}

/**
 * Centre de notifications — LOOP 00 : notifications de démonstration,
 * gérées côté navigateur. Le module Notifications (LOOP 20) branchera
 * les notifications persistées et temps réel.
 */
const items = ref<AppNotification[]>([
    {
        id: 'n1',
        title: 'Départ retardé',
        body: 'Ouagadougou → Bamako : retard estimé de 25 min (démo).',
        at: minutesAgo(6),
        read: false,
        tone: 'warning',
    },
    {
        id: 'n2',
        title: 'Clôture de caisse',
        body: 'Gare centrale : caisse du matin clôturée sans écart (démo).',
        at: minutesAgo(48),
        read: false,
        tone: 'success',
    },
    {
        id: 'n3',
        title: 'Maintenance planifiée',
        body: 'Bus 11 KK 4521 : vidange prévue demain à 07:00 (démo).',
        at: minutesAgo(190),
        read: false,
        tone: 'info',
    },
]);

export function useNotifications() {
    const unread = computed(() => items.value.filter((n) => !n.read).length);

    function markRead(id: string): void {
        const item = items.value.find((n) => n.id === id);
        if (item) item.read = true;
    }

    function markAllRead(): void {
        items.value.forEach((n) => (n.read = true));
    }

    return { items, unread, markRead, markAllRead };
}
