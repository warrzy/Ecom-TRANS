import { expect, test } from './fixtures';

test('la barre latérale se replie et garde son état', async ({ page }) => {
    await page.goto('/dashboard');
    const sidebar = page.getByTestId('sidebar');
    await expect(sidebar).toHaveAttribute('data-collapsed', 'false');
    await page.getByTestId('sidebar-toggle').click();
    await expect(sidebar).toHaveAttribute('data-collapsed', 'true');
    await page.reload();
    await expect(page.getByTestId('sidebar')).toHaveAttribute('data-collapsed', 'true');
});

test('le mode sombre s’active et persiste', async ({ page }) => {
    await page.goto('/dashboard');
    await page.getByTestId('theme-menu').click();
    await page.getByTestId('theme-dark').click();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await page.reload();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await page.getByTestId('theme-menu').click();
    await page.getByTestId('theme-light').click();
    await expect(page.locator('html')).not.toHaveClass(/dark/);
});

test('la recherche globale (Ctrl K) navigue vers une page', async ({ page }) => {
    await page.goto('/dashboard');
    await page.keyboard.press('Control+k');
    const palette = page.getByTestId('command-palette');
    await expect(palette).toBeVisible();
    await page.getByTestId('command-input').fill('xyzxyz');
    await expect(page.getByTestId('command-empty')).toBeVisible();
    await page.getByTestId('command-input').fill('feuille');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/feuille-de-route$/);
});

test('le centre de notifications marque tout comme lu après confirmation', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page.getByTestId('notifications-count')).toHaveText('3');
    await page.getByTestId('notifications-trigger').click();
    await expect(page.getByTestId('notifications-panel')).toBeVisible();
    await page.getByTestId('notifications-mark-all').click();
    const dialog = page.getByRole('alertdialog');
    await expect(dialog).toContainText('Marquer toutes les notifications comme lues');
    await dialog.getByRole('button', { name: 'Tout marquer comme lu' }).click();
    await expect(page.getByTestId('notifications-count')).toHaveCount(0);
    await expect(page.getByText('Toutes les notifications sont marquées comme lues.')).toBeVisible();
});
