import { expect, test } from './fixtures';

for (const path of ['/', '/demo', '/feuille-de-route']) {
    test(`pas de débordement horizontal sur ${path}`, async ({ page }) => {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow).toBeLessThanOrEqual(0);
    });
}

test('navigation mobile ou barre latérale selon la largeur', async ({ page }) => {
    await page.goto('/demo');
    const width = page.viewportSize()?.width ?? 0;
    if (width >= 1024) {
        await expect(page.getByTestId('sidebar')).toBeVisible();
        await expect(page.getByTestId('mobile-menu-trigger')).toBeHidden();
        return;
    }
    await expect(page.getByTestId('sidebar')).toBeHidden();
    await page.getByTestId('mobile-menu-trigger').click();
    const nav = page.getByTestId('mobile-nav');
    await expect(nav).toBeVisible();
    await nav.getByRole('link', { name: 'Feuille de route' }).click();
    await expect(page).toHaveURL(/\/feuille-de-route$/);
    await expect(page.getByTestId('mobile-nav')).toHaveCount(0);
});

test('barre d’onglets mobile : destinations principales et accès au menu complet', async ({ page }) => {
    await page.goto('/demo');
    const width = page.viewportSize()?.width ?? 0;
    const tabbar = page.getByTestId('mobile-tabbar');
    if (width >= 1024) {
        await expect(tabbar).toBeHidden();
        return;
    }
    await expect(tabbar).toBeVisible();
    await expect(tabbar.getByRole('link', { name: 'Tableau de bord démo' })).toHaveAttribute('aria-current', 'page');
    await tabbar.getByTestId('mobile-tabbar-menu').click();
    await expect(page.getByTestId('mobile-nav')).toBeVisible();
});
