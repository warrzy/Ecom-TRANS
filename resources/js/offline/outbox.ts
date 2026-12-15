/**
 * File d'opérations hors connexion (« outbox »), cloisonnée par compagnie.
 *
 * - Chaque opération porte un identifiant unique et une clé d'idempotence :
 *   rejouée plusieurs fois, elle n'est appliquée qu'une fois côté serveur.
 * - Synchronisation dans l'ordre d'enregistrement, nouvelle tentative avec
 *   délai croissant pour les erreurs réseau ; un conflit (409) ou un refus
 *   métier (422) n'est jamais rejoué automatiquement.
 * - Une vente définitive de billet hors connexion n'est autorisée que sur un
 *   inventaire de sièges réservé à l'appareil (voir docs/OFFLINE_STRATEGY.md) :
 *   ce module transporte l'opération, il ne décide pas de sa validité.
 */
export type OutboxStatus = 'pending' | 'syncing' | 'done' | 'conflict' | 'rejected';

export interface OutboxOperation<T = unknown> {
    id: string;
    companyId: string;
    type: string;
    payload: T;
    idempotencyKey: string;
    createdAt: number;
    attempts: number;
    nextAttemptAt: number;
    status: OutboxStatus;
    error?: string;
}

/** Stockage (IndexedDB dans le navigateur, mémoire dans les tests). */
export interface OutboxStore {
    put(op: OutboxOperation): Promise<void>;
    list(companyId: string): Promise<OutboxOperation[]>;
    remove(id: string): Promise<void>;
}

export type SendResult = { ok: true } | { ok: false; status: number; message?: string };
export type Sender = (op: OutboxOperation) => Promise<SendResult>;

export function uuid(): string {
    return (
        globalThis.crypto?.randomUUID?.() ??
        'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
        })
    );
}

export class Outbox {
    constructor(
        private readonly store: OutboxStore,
        private readonly now: () => number = () => Date.now(),
    ) {}

    async enqueue<T>(companyId: string, type: string, payload: T): Promise<OutboxOperation<T>> {
        if (!companyId) throw new Error('Une opération hors connexion doit appartenir à une compagnie.');
        const op: OutboxOperation<T> = {
            id: uuid(),
            companyId,
            type,
            payload,
            idempotencyKey: uuid(),
            createdAt: this.now(),
            attempts: 0,
            nextAttemptAt: this.now(),
            status: 'pending',
        };
        await this.store.put(op);
        return op;
    }

    async pending(companyId: string): Promise<OutboxOperation[]> {
        return (await this.store.list(companyId))
            .filter((op) => op.status === 'pending' || op.status === 'syncing')
            .sort((a, b) => a.createdAt - b.createdAt);
    }

    async needsAttention(companyId: string): Promise<OutboxOperation[]> {
        return (await this.store.list(companyId)).filter((op) => op.status === 'conflict' || op.status === 'rejected');
    }

    /**
     * Synchronise les opérations dues, dans l'ordre. S'arrête à la première
     * erreur réseau (l'ordre des opérations est préservé).
     */
    async flush(companyId: string, send: Sender): Promise<{ sent: number; remaining: number }> {
        let sent = 0;
        for (const op of await this.pending(companyId)) {
            if (op.nextAttemptAt > this.now()) break;
            op.status = 'syncing';
            op.attempts += 1;
            await this.store.put(op);

            let result: SendResult;
            try {
                result = await send(op);
            } catch {
                result = { ok: false, status: 0 };
            }

            if (result.ok) {
                await this.store.remove(op.id);
                sent += 1;
                continue;
            }
            if (result.status === 409 || result.status === 422) {
                op.status = result.status === 409 ? 'conflict' : 'rejected';
                op.error = result.message;
                await this.store.put(op);
                continue;
            }
            // Réseau ou serveur indisponible : nouvelle tentative avec délai croissant (max 5 min).
            op.status = 'pending';
            op.nextAttemptAt = this.now() + Math.min(5 * 60_000, 2 ** op.attempts * 1000);
            await this.store.put(op);
            break;
        }
        return { sent, remaining: (await this.pending(companyId)).length };
    }

    /**
     * Effacement à la déconnexion : refusé tant que des opérations ne sont pas
     * synchronisées, sauf confirmation explicite (perte de données assumée).
     */
    async clear(companyId: string, force = false): Promise<boolean> {
        const all = await this.store.list(companyId);
        if (!force && all.some((op) => op.status === 'pending' || op.status === 'syncing')) return false;
        for (const op of all) await this.store.remove(op.id);
        return true;
    }
}

export class MemoryOutboxStore implements OutboxStore {
    private readonly items = new Map<string, OutboxOperation>();

    async put(op: OutboxOperation): Promise<void> {
        this.items.set(op.id, structuredClone(op));
    }

    async list(companyId: string): Promise<OutboxOperation[]> {
        return [...this.items.values()].filter((op) => op.companyId === companyId).map((op) => structuredClone(op));
    }

    async remove(id: string): Promise<void> {
        this.items.delete(id);
    }
}

/** Stockage IndexedDB (navigateur, PWA, WebView Capacitor). */
export class IndexedDbOutboxStore implements OutboxStore {
    private db: Promise<IDBDatabase> | null = null;

    constructor(private readonly name = 'transpro-outbox') {}

    private open(): Promise<IDBDatabase> {
        this.db ??= new Promise((resolve, reject) => {
            const request = indexedDB.open(this.name, 1);
            request.onupgradeneeded = () => {
                const store = request.result.createObjectStore('operations', { keyPath: 'id' });
                store.createIndex('companyId', 'companyId');
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
        return this.db;
    }

    private async tx<T>(mode: IDBTransactionMode, run: (store: IDBObjectStore) => IDBRequest<T>): Promise<T> {
        const db = await this.open();
        return new Promise((resolve, reject) => {
            const request = run(db.transaction('operations', mode).objectStore('operations'));
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    async put(op: OutboxOperation): Promise<void> {
        await this.tx('readwrite', (s) => s.put(op));
    }

    async list(companyId: string): Promise<OutboxOperation[]> {
        return this.tx('readonly', (s) => s.index('companyId').getAll(companyId) as IDBRequest<OutboxOperation[]>);
    }

    async remove(id: string): Promise<void> {
        await this.tx('readwrite', (s) => s.delete(id));
    }
}
