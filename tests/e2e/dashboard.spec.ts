import { expect, test } from './fixtures';

test.describe('dashboard de démonstration', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/dashboard');
    });

    test('affiche les indicateurs et charge les graphiques différés', async ({ page }) => {
        await expect(page.getByTestId('demo-badge')).toHaveText('Démonstration');
        await expect(page.getByTestId('kpi-card')).toHaveCount(6);
        for (const label of [
            'Voyages du jour',
            'Billets vendus',
            "Chiffre d'affaires",
            'Taux de remplissage',
            'Bus disponibles',
            'Colis en transit',
        ]) {
            await expect(page.getByTestId('kpi-card').filter({ hasText: label })).toBeVisible();
        }
        await expect(page.getByTestId('kpi-card').filter({ hasText: "Chiffre d'affaires" })).toContainText('FCFA');

        await expect(page.getByTestId('sales-chart')).toBeVisible();
        await expect(page.getByTestId('chart-skeleton')).toHaveCount(0);
        await expect(page.getByTestId('sales-by-agency').getByRole('progressbar')).toHaveCount(4);
        await expect(page.getByTestId('top-routes').getByRole('listitem')).toHaveCount(5);
        await expect(page.getByTestId('activity-feed').getByRole('listitem').first()).toBeVisible();
    });

    test('le tableau des départs se trie, se filtre et gère l’état vide', async ({ page }) => {
        const table = page.getByTestId('departures-table');
        const rows = table.getByTestId('departure-row');
        await expect(rows.first()).toBeVisible();

        const firstTime = async () => (await rows.first().locator('td').first().innerText()).trim();
        const ascending = await firstTime();
        await table.getByRole('button', { name: 'Heure' }).click();
        expect((await firstTime()) >= ascending).toBe(true);
        await expect(table.getByRole('columnheader', { name: 'Heure' })).toHaveAttribute('aria-sort', 'descending');

        await page.getByTestId('departures-search').fill('zzzz-introuvable');
        await expect(page.getByTestId('departures-empty')).toContainText('Aucun départ ne correspond');
        await page.getByRole('button', { name: 'Réinitialiser les filtres' }).click();
        await expect(rows.first()).toBeVisible();

        await page.getByTestId('departures-search').fill('Ouagadougou');
        for (const text of await rows.allInnerTexts()) expect(text).toContain('Ouagadougou');
    });

    test('les sélecteurs de compagnie et d’agence filtrent les données', async ({ page }) => {
        await page.getByTestId('agency-select').locator('select').selectOption('banfora');
        await expect(page).toHaveURL(/agency=banfora/);
        await expect(page.getByRole('main')).toContainText('Agence Banfora (Banfora)');

        await page.getByTestId('company-select').locator('select').selectOption('faso-liaisons');
        await expect(page).toHaveURL(/company=faso-liaisons/);
        await expect(page.getByTestId('agency-select').locator('option')).toHaveCount(4);
        await expect(page.getByRole('main')).toContainText('Faso Liaisons');
    });
});
