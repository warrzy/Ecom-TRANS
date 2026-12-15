import { MemoryOutboxStore, Outbox } from '@/offline/outbox';
import { describe, expect, it, vi } from 'vitest';

describe('file hors connexion', () => {
    it('isolates operations per company and gives each a unique idempotency key', async () => {
        const outbox = new Outbox(new MemoryOutboxStore());
        const a = await outbox.enqueue('compagnie-a', 'parcel.create', { weight: 12 });
        await outbox.enqueue('compagnie-b', 'parcel.create', { weight: 3 });

        expect(await outbox.pending('compagnie-a')).toHaveLength(1);
        expect(a.idempotencyKey).not.toBe(a.id);
        await expect(outbox.enqueue('', 'x', {})).rejects.toThrow('compagnie');
    });

    it('syncs in order, keeps order on network failure and retries with backoff', async () => {
        let now = 1_000;
        const outbox = new Outbox(new MemoryOutboxStore(), () => now);
        const first = await outbox.enqueue('c', 'op', 1);
        now += 1;
        await outbox.enqueue('c', 'op', 2);

        const offline = vi.fn().mockRejectedValue(new TypeError('Failed to fetch'));
        expect(await outbox.flush('c', offline)).toEqual({ sent: 0, remaining: 2 });
        expect(offline).toHaveBeenCalledTimes(1); // arrêt à la première erreur réseau

        const online = vi.fn().mockResolvedValue({ ok: true });
        expect((await outbox.flush('c', online)).sent).toBe(0); // délai de nouvelle tentative
        now += 5_000;
        expect(await outbox.flush('c', online)).toEqual({ sent: 2, remaining: 0 });
        expect(online.mock.calls[0]![0].id).toBe(first.id);
        expect(online.mock.calls[0]![0].idempotencyKey).toBe(first.idempotencyKey); // même clé rejouée
    });

    it('never replays conflicts or business refusals automatically', async () => {
        const outbox = new Outbox(new MemoryOutboxStore());
        await outbox.enqueue('c', 'ticket.sell', { seat: 12 });
        await outbox.enqueue('c', 'ticket.sell', { seat: 13 });

        const send = vi
            .fn()
            .mockResolvedValueOnce({ ok: false, status: 409, message: 'Siège déjà vendu' })
            .mockResolvedValueOnce({ ok: false, status: 422 });
        await outbox.flush('c', send);
        const attention = await outbox.needsAttention('c');
        expect(attention.map((o) => o.status)).toEqual(['conflict', 'rejected']);
        expect(attention[0]!.error).toBe('Siège déjà vendu');
        expect(await outbox.pending('c')).toHaveLength(0);
    });

    it('refuses to wipe unsynchronised operations at logout unless forced', async () => {
        const outbox = new Outbox(new MemoryOutboxStore());
        await outbox.enqueue('c', 'op', {});
        expect(await outbox.clear('c')).toBe(false);
        expect(await outbox.clear('c', true)).toBe(true);
        expect(await outbox.pending('c')).toHaveLength(0);
    });
});
