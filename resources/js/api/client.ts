import { routes } from './routes';
import type { ApiError as ApiErrorBody, ApiOperations, OperationId } from './schema';

/**
 * Client TypeScript de l'API v1, partagé par le web, la PWA et les applications
 * Capacitor (aucune dépendance au navigateur hors `fetch`).
 *
 *   const api = createApiClient({ baseUrl: 'https://app.transpro.africa/api/v1', getToken, getCompany });
 *   const page = await api.call('listMembers', { query: { status: 'active' } });
 */
export interface ApiClientOptions {
    baseUrl: string;
    /** Jeton Bearer (stockage sécurisé de l'appareil). */
    getToken?: () => string | null | Promise<string | null>;
    /** Identifiant public de la compagnie active (en-tête X-Company). */
    getCompany?: () => string | null;
    /** Appelé sur 401 (jeton expiré ou révoqué). */
    onUnauthorized?: () => void;
    fetch?: typeof fetch;
}

type Args<K extends OperationId> = (ApiOperations[K]['params'] extends Record<string, never>
    ? { params?: undefined }
    : { params: ApiOperations[K]['params'] }) & {
    query?: ApiOperations[K]['query'];
    body?: ApiOperations[K]['body'];
    signal?: AbortSignal;
};

/** Erreur standard de l'API : code stable, message français, erreurs de validation. */
export class ApiError extends Error {
    constructor(
        public readonly status: number,
        public readonly code: string,
        message: string,
        public readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
        this.name = 'ApiError';
    }

    /** Erreur réseau (hors connexion, délai) : la requête peut être rejouée plus tard. */
    get offline(): boolean {
        return this.status === 0;
    }
}

export function buildPath(template: string, params: Record<string, string | number> = {}): string {
    return template.replace(/\{(\w+)\}/g, (_, name: string) => {
        const value = params[name];
        if (value === undefined) throw new Error(`Paramètre manquant : ${name}`);
        return encodeURIComponent(String(value));
    });
}

export function createApiClient(options: ApiClientOptions) {
    const doFetch = options.fetch ?? globalThis.fetch.bind(globalThis);

    async function call<K extends OperationId>(operation: K, args: Args<K> = {} as Args<K>): Promise<ApiOperations[K]['response']> {
        const route = routes[operation];
        const url = new URL(options.baseUrl.replace(/\/$/, '') + buildPath(route.path, (args.params ?? {}) as Record<string, string | number>));
        for (const [name, value] of Object.entries(args.query ?? {})) {
            if (value !== undefined && value !== null && value !== '') url.searchParams.set(name, String(value));
        }

        const headers: Record<string, string> = { Accept: 'application/json' };
        if (args.body !== undefined) headers['Content-Type'] = 'application/json';
        const token = route.auth ? await options.getToken?.() : null;
        if (token) headers.Authorization = `Bearer ${token}`;
        const company = options.getCompany?.();
        if (company) headers['X-Company'] = company;

        let response: Response;
        try {
            response = await doFetch(url.toString(), {
                method: route.method,
                headers,
                body: args.body !== undefined ? JSON.stringify(args.body) : undefined,
                signal: args.signal,
            });
        } catch {
            throw new ApiError(0, 'network_error', 'Connexion impossible. Vérifiez votre accès à Internet.');
        }

        const payload = (await response.json().catch(() => null)) as unknown;
        if (!response.ok) {
            const body = (payload ?? {}) as Partial<ApiErrorBody>;
            if (response.status === 401) options.onUnauthorized?.();
            throw new ApiError(response.status, body.code ?? `http_${response.status}`, body.message ?? 'Erreur inattendue.', body.errors ?? {});
        }

        return payload as ApiOperations[K]['response'];
    }

    return { call };
}

export type ApiClient = ReturnType<typeof createApiClient>;
