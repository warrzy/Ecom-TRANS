import { expect, test } from './fixtures';
import { loginAs } from './helpers';

test('espace compagnie : tableau sur desktop, cartes sur mobile, sans débordement', async ({ page }) => {
    await loginAs(page, 'multi@e2e.test');
    // Responsable d'agence dans la seconde compagnie : consultation des collaborateurs.
    await page.goto('/compagnies');
    const agency = page.getByTestId('company-list').getByRole('listitem').filter({ hasText: "Responsable d'agence" });
    if ((await agency.getByTestId('company-current').count()) === 0)
        await agency.getByRole('button', { name: 'Travailler dans cette compagnie' }).click();
    await expect(page).toHaveURL(/\/(espace|compagnies)$/);

    for (const path of ['/app', '/app/collaborateurs', '/compagnies']) {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, path).toBeLessThanOrEqual(0);
    }

    await page.goto('/app/collaborateurs');
    const wide = (page.viewportSize()?.width ?? 0) >= 768;
    await expect(page.getByTestId(wide ? 'members-table' : 'members-cards')).toBeVisible();
    await expect(page.getByTestId(wide ? 'members-cards' : 'members-table')).toBeHidden();
});
