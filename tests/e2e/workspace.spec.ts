import { expect, test } from './fixtures';
import { fillOtp, login, totp, TOTP_SECRET } from './helpers';

// Un seul scénario (une seule connexion TOTP : le code d'un intervalle n'est utilisable qu'une fois).
test('propriétaire : collaborateurs, invitation, suspension, rôle personnalisé et journal', async ({ page }) => {
    await login(page, 'proprietaire@e2e.test');
    await expect(page).toHaveURL(/double-authentification/);
    await fillOtp(page, totp(TOTP_SECRET));
    await expect(page).toHaveURL(/\/espace$/);

    await test.step('tableau de bord de la compagnie', async () => {
        await page.getByTestId('open-workspace').click();
        await expect(page.getByTestId('workspace-title')).toHaveText('Sahel Express');
        await expect(page.getByTestId('workspace-stats')).toContainText('Collaborateurs actifs');
        await expect(page.getByTestId('sidebar').getByRole('link', { name: 'Collaborateurs' })).toBeVisible();
    });

    await test.step('recherche et fiche collaborateur', async () => {
        await page.getByTestId('sidebar').getByRole('link', { name: 'Collaborateurs' }).click();
        await expect(page.getByTestId('member-row').filter({ hasText: 'Multi E2E' })).toHaveCount(1);
        await page.getByTestId('members-search').fill('multi');
        await expect(page.getByTestId('member-row')).toHaveCount(1);
        await page.getByTestId('member-row').getByRole('link', { name: 'Multi E2E', exact: true }).click();
        await expect(page.getByTestId('member-name')).toHaveText('Multi E2E');
        await expect(page.getByTestId('effective-permissions')).toContainText('Billets');
    });

    await test.step('suspension avec motif puis réactivation', async () => {
        await page.getByTestId('member-suspend').click();
        await page.getByLabel('Motif').fill('Formation hors site');
        await page.getByTestId('status-confirm').click();
        await expect(page.getByTestId('member-status')).toHaveText('Suspendu');
        await page.getByTestId('member-reactivate').click();
        await page.getByTestId('status-confirm').click();
        await expect(page.getByTestId('member-status')).toHaveText('Actif');
    });

    await test.step('invitation par e-mail', async () => {
        await page.goto('/app/invitations');
        await page.getByTestId('invite-open').click();
        await page.getByLabel('Prénom').fill('Awa');
        await page.getByLabel('E-mail').fill('awa.sawadogo@e2e.test');
        await page.getByTestId('invite-role').locator('select').selectOption('controller');
        await page.getByTestId('invite-submit').click();
        await expect(page.getByTestId('invitations-list')).toContainText('Awa');
        await expect(page.getByTestId('invitations-list')).toContainText('Contrôleur');
    });

    await test.step('rôle personnalisé via la matrice', async () => {
        await page.goto('/app/roles');
        await page.getByTestId('role-create').click();
        await page.getByTestId('role-label').fill('Chef de quai');
        await page.locator('[data-permission="boarding.view"]').check();
        await page.locator('[data-permission="boarding.validate"]').check();
        await page.getByTestId('role-save').click();
        await expect(page.getByTestId('roles-list')).toContainText('Chef de quai');
        await page
            .getByTestId('roles-list')
            .getByRole('button', { name: /Chef de quai/ })
            .click();
        await expect(page.getByTestId('role-detail')).toContainText('Personnalisé');
    });

    await test.step('journal d’audit', async () => {
        await page.goto('/app/journal');
        const journal = page.getByTestId('audit-list');
        await expect(journal).toContainText('Rôle personnalisé créé');
        await expect(journal).toContainText('Invitation envoyée');
        await expect(journal).toContainText('Collaborateur suspendu');
    });
});

test(
    'un guichetier ne voit ni ne peut ouvrir les écrans d’administration',
    { annotation: { type: 'expected-status', description: '403' } },
    async ({ page }) => {
        const { loginAs } = await import('./helpers');
        await loginAs(page, 'multi@e2e.test');
        await page.goto('/compagnies');
        const sahel = page.getByTestId('company-list').getByRole('listitem').filter({ hasText: 'Sahel Express' });
        if ((await sahel.getByTestId('company-current').count()) === 0)
            await sahel.getByRole('button', { name: 'Travailler dans cette compagnie' }).click();
        await expect(page.getByTestId('company-switcher')).toContainText('Sahel Express');

        await expect(page.getByTestId('sidebar').getByRole('link', { name: 'Collaborateurs' })).toHaveCount(0);
        const response = await page.goto('/app/collaborateurs');
        expect(response?.status()).toBe(403);
    },
);
