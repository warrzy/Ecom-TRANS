import { test as base, expect } from '@playwright/test';

/**
 * Chaque test échoue si la page émet une erreur console, une exception
 * non interceptée ou une requête réseau en échec (>= 400) vers l'application.
 */
export const test = base.extend<{ guard: void }>({
    guard: [
        async ({ page, baseURL }, use) => {
            // Les QR codes 2FA, secrets et codes de récupération sont floutés dans
            // toute capture automatique (échecs, rapports CI). Le texte reste lisible
            // par les tests eux-mêmes (innerText n'est pas affecté par le flou).
            await page.addInitScript(() => {
                const style = document.createElement('style');
                style.textContent = '[data-sensitive]{filter:blur(10px)!important}';
                document.addEventListener('DOMContentLoaded', () => document.head.appendChild(style));
            });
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
