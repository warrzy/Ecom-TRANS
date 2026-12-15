import { test as base, expect } from '@playwright/test';

/**
 * Chaque test échoue si la page émet une erreur console, une exception
 * non interceptée ou une requête réseau en échec (>= 400) vers l'application.
 */
export const test = base.extend<{ guard: void }>({
    guard: [
        async ({ page, baseURL }, use) => {
            const problems: string[] = [];
            page.on('console', (msg) => {
                if (msg.type() === 'error') problems.push(`console: ${msg.text()}`);
            });
            page.on('pageerror', (err) => problems.push(`pageerror: ${err.message}`));
            page.on('response', (res) => {
                if (res.url().startsWith(baseURL ?? '') && res.status() >= 400) problems.push(`http ${res.status()}: ${res.url()}`);
            });
            await use();
            expect(problems, problems.join('\n')).toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };
