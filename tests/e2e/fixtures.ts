import { test as base, expect } from '@playwright/test';

/**
 * Chaque test échoue si la page émet une erreur console, une exception
 * non interceptée ou une requête réseau en échec (>= 400) vers l'application.
 * Un refus attendu se déclare par l'annotation { type: 'expected-status', description: '403' } ;
 * une erreur console attendue (tests hors connexion) par { type: 'allow-console', description: 'extrait' }.
 */
export const test = base.extend<{ guard: void }>({
    guard: [
        async ({ page, baseURL }, use, testInfo) => {
            // Les QR codes 2FA, secrets et codes de récupération sont floutés dans
            // toute capture automatique (échecs, rapports CI). Le texte reste lisible
            // par les tests eux-mêmes (innerText n'est pas affecté par le flou).
            await page.addInitScript(() => {
                const style = document.createElement('style');
                style.textContent = '[data-sensitive]{filter:blur(10px)!important}';
                document.addEventListener('DOMContentLoaded', () => document.head.appendChild(style));
            });
            const problems: string[] = [];
            const expected = new Set(testInfo.annotations.filter((a) => a.type === 'expected-status').map((a) => Number(a.description)));
            const allowed = testInfo.annotations.filter((a) => a.type === 'allow-console').map((a) => a.description ?? '');
            const expectedConsole = (text: string) =>
                [...expected].some((code) => text.includes(`status of ${code}`)) ||
                allowed.some((fragment) => fragment !== '' && text.includes(fragment));
            page.on('console', (msg) => {
                if (msg.type() === 'error' && !expectedConsole(msg.text())) problems.push(`console: ${msg.text()}`);
            });
            page.on('pageerror', (err) => problems.push(`pageerror: ${err.message}`));
            page.on('response', (res) => {
                if (res.url().startsWith(baseURL ?? '') && res.status() >= 400 && !expected.has(res.status()))
                    problems.push(`http ${res.status()}: ${res.url()}`);
            });
            await use();
            expect(problems, problems.join('\n')).toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };
