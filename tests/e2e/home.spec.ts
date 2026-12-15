import { expect, test } from './fixtures';

test('la page d’accueil présente le produit et mène au dashboard de démonstration', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveTitle(/ECOM TRANS/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('transport routier');
    await expect(page.getByTestId('countries').getByRole('listitem')).toHaveCount(6);
    await expect(page.getByTestId('countries')).toContainText("Côte d'Ivoire");

    await page.getByTestId('cta-dashboard').click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByTestId('demo-banner')).toContainText('Données de démonstration');
});

test('la feuille de route liste les 30 loops', async ({ page }) => {
    await page.goto('/feuille-de-route');
    await expect(page.getByRole('heading', { level: 1, name: 'Feuille de route' })).toBeVisible();
    await expect(page.getByTestId('loops').getByRole('listitem')).toHaveCount(30);
    await expect(page.getByTestId('loops')).toContainText('Déploiement et production');
});

test('l’API de santé répond', async ({ request }) => {
    const response = await request.get('/api/v1/health');
    expect(response.ok()).toBe(true);
    expect(await response.json()).toMatchObject({ status: 'ok', checks: { database: true, redis: true } });
});
