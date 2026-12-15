import { expect, test } from './fixtures';
import { loginAs } from './helpers';

test('collaborateur multi-compagnies : sélecteur, changement et mémorisation', async ({ page }) => {
    await loginAs(page, 'multi@e2e.test');

    const switcher = page.getByTestId('company-switcher');
    await expect(switcher).toContainText('Sahel Express');

    await switcher.click();
    const options = page.locator('[data-testid^="company-option-"]');
    await expect(options).toHaveCount(2);
    await expect(options.filter({ hasText: 'Sahel Express' })).toContainText('Guichetier');
    const other = options.filter({ hasNotText: 'Sahel Express' });
    const otherName = (await other.locator('span.font-medium').first().innerText()).trim();
    await expect(other).toContainText("Responsable d'agence");
    await other.click();

    await expect(page).toHaveURL(/\/espace$/);
    await expect(page.getByTestId('company-switcher')).toContainText(otherName);

    await page.goto('/compagnies');
    await expect(page.getByTestId('company-list').getByRole('listitem')).toHaveCount(2);
    await expect(page.getByTestId('company-current')).toHaveCount(1);
    await expect(
        page
            .getByTestId('company-list')
            .getByRole('listitem')
            .filter({ has: page.getByTestId('company-current') }),
    ).toContainText(otherName);
});
