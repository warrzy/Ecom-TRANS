import { expect, test } from './fixtures';
import { loginAs } from './helpers';

for (const path of ['/connexion', '/inscription', '/inscription/compagnie', '/mot-de-passe/oublie']) {
    test(`page ${path} : pas de débordement horizontal`, async ({ page }) => {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow).toBeLessThanOrEqual(0);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    });
}

test('espace privé et profil sans débordement', async ({ page }) => {
    await loginAs(page, 'mobile@e2e.test');
    for (const path of ['/espace', '/compte/profil', '/compte/securite', '/compte/sessions']) {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, path).toBeLessThanOrEqual(0);
    }
});

test('navigation clavier sur le formulaire de connexion', async ({ page }) => {
    await page.goto('/connexion');
    await page.getByLabel('E-mail ou téléphone').focus();
    await page.keyboard.type('voyageur@e2e.test');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('textbox', { name: 'Mot de passe', exact: true })).toBeFocused();
});
