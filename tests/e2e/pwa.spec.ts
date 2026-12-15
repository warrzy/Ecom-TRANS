import { expect, test } from './fixtures';

test(
    'PWA : service worker actif, page hors ligne et bandeau de connectivité',
    { annotation: { type: 'allow-console', description: 'ERR_INTERNET_DISCONNECTED' } },
    async ({ page, context }) => {
        await page.goto('/');
        const scope = await page.evaluate(async () => (await navigator.serviceWorker.ready).scope);
        expect(scope).toMatch(/\/$/);

        // Le service worker doit contrôler la page avant de couper le réseau.
        await page.reload();
        await expect.poll(() => page.evaluate(() => navigator.serviceWorker.controller !== null)).toBe(true);

        await page.goto('/feuille-de-route');
        await context.setOffline(true);
        await expect(page.getByTestId('offline-banner')).toBeVisible();

        await page.goto('/demo').catch(() => undefined);
        await expect(page.getByTestId('offline-page')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Vous êtes hors connexion' })).toBeVisible();

        // Aucune page applicative n'est servie depuis le cache.
        const cached = await page.evaluate(async () => {
            const urls: string[] = [];
            for (const name of await caches.keys()) for (const req of await (await caches.open(name)).keys()) urls.push(new URL(req.url).pathname);
            return urls;
        });
        expect(cached.some((p) => p === '/' || p === '/feuille-de-route' || p.startsWith('/api') || p.startsWith('/espace'))).toBe(false);

        await context.setOffline(false);
    },
);
