import AxeBuilder from '@axe-core/playwright';
import type { Page } from '@playwright/test';
import { expect, test } from './fixtures';
import { loginAs } from './helpers';

/** Accessibilité (WCAG 2.1 AA, dont contrastes) : aucune violation grave ou critique. */
async function audit(page: Page, label: string): Promise<string[]> {
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    return blocking.map((v) => `${label} — ${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`);
}

for (const scheme of ['light', 'dark'] as const) {
    test.describe(`thème ${scheme}`, () => {
        test.use({ colorScheme: scheme });

        test('pages publiques et d’authentification', async ({ page }) => {
            const found: string[] = [];
            for (const path of ['/', '/connexion', '/inscription', '/inscription/compagnie', '/mot-de-passe/oublie', '/feuille-de-route', '/demo']) {
                await page.goto(path);
                await page.waitForLoadState('networkidle');
                found.push(...(await audit(page, `${scheme} ${path}`)));
            }
            expect(found).toEqual([]);
        });

        test('espace privé', async ({ page }) => {
            await loginAs(page, scheme === 'light' ? 'voyageur@e2e.test' : 'profil@e2e.test');
            const found: string[] = [];
            for (const path of ['/espace', '/compte/profil', '/compte/securite', '/compte/sessions']) {
                await page.goto(path);
                await page.waitForLoadState('networkidle');
                found.push(...(await audit(page, `${scheme} ${path}`)));
            }
            expect(found).toEqual([]);
        });
    });
}
