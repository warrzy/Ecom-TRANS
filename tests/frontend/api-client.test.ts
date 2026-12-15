import { ApiError, buildPath, createApiClient } from '@/api/client';
import { describe, expect, it, vi } from 'vitest';

function fakeFetch(status: number, body: unknown) {
    return vi.fn(async () => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }));
}

describe('client API v1', () => {
    it('builds paths, query, auth and company headers from the contract', async () => {
        const fetch = fakeFetch(200, {
            data: [],
            meta: { current_page: 1, last_page: 1, per_page: 25, total: 0 },
            links: { prev: null, next: null },
        });
        const api = createApiClient({ baseUrl: 'https://api.test/api/v1/', getToken: () => 'jeton', getCompany: () => 'uuid-compagnie', fetch });

        await api.call('listMembers', { query: { status: 'active', q: '' } });

        const [url, init] = fetch.mock.calls[0] as unknown as [string, RequestInit];
        expect(url).toBe('https://api.test/api/v1/company/members?status=active');
        expect(init.method).toBe('GET');
        expect(init.headers).toMatchObject({ Authorization: 'Bearer jeton', 'X-Company': 'uuid-compagnie', Accept: 'application/json' });
    });

    it('sends JSON bodies and never the token on public operations', async () => {
        const fetch = fakeFetch(202, { data: { two_factor_required: true, challenge_token: 'x', expires_in: 300 } });
        const api = createApiClient({ baseUrl: 'https://api.test/api/v1', getToken: () => 'jeton', fetch });

        await api.call('issueToken', { body: { identifier: 'a@b.test', password: 'secret', device_name: 'Caisse' } });

        const [, init] = fetch.mock.calls[0] as unknown as [string, RequestInit];
        expect(init.headers).not.toHaveProperty('Authorization');
        expect(JSON.parse(String(init.body))).toMatchObject({ device_name: 'Caisse' });
    });

    it('maps standard errors and network failures', async () => {
        const unauthorized = vi.fn();
        const api = createApiClient({
            baseUrl: 'https://api.test/api/v1',
            fetch: fakeFetch(401, { message: 'Authentification requise.', code: 'unauthenticated' }),
            onUnauthorized: unauthorized,
        });
        await expect(api.call('getMe')).rejects.toMatchObject({ status: 401, code: 'unauthenticated' });
        expect(unauthorized).toHaveBeenCalledOnce();

        const offline = createApiClient({
            baseUrl: 'https://api.test/api/v1',
            fetch: vi.fn(async () => Promise.reject(new TypeError('Failed to fetch'))),
        });
        const error = await offline.call('getMe').catch((e: unknown) => e);
        expect(error).toBeInstanceOf(ApiError);
        expect((error as ApiError).offline).toBe(true);
    });

    it('encodes path parameters', () => {
        expect(buildPath('/company/members/{member}', { member: 12 })).toBe('/company/members/12');
        expect(() => buildPath('/company/roles/{role}')).toThrow('Paramètre manquant');
    });
});
