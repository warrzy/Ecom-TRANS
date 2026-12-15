import { expect, test } from './fixtures';
import { fillOtp, loginAs, totp } from './helpers';

test('profil : modification et préférences', async ({ page }) => {
    await loginAs(page, 'profil@e2e.test');
    await page.goto('/compte/profil');
    await page.getByLabel('Prénom').fill('Mariam');
    await page.getByLabel('Ville').fill('Bobo-Dioulasso');
    await page.getByRole('checkbox', { name: 'WhatsApp' }).check();
    await page.getByTestId('profile-submit').click();
    await expect(page.getByText('Profil mis à jour.')).toBeVisible();

    await page.reload();
    await expect(page.getByLabel('Prénom')).toHaveValue('Mariam');
    await expect(page.getByLabel('Ville')).toHaveValue('Bobo-Dioulasso');
    await expect(page.getByTestId('user-menu')).toHaveAttribute('aria-label', /Mariam/);
});

test('sécurité : activation de la double authentification et codes de récupération', async ({ page }) => {
    await loginAs(page, 'securite@e2e.test');
    await page.goto('/compte/securite');
    await page.getByTestId('two-factor-enable').click();
    await expect(page.getByTestId('two-factor-qr')).toBeVisible();

    const secret = (await page.getByTestId('two-factor-secret').innerText()).trim();
    await fillOtp(page, totp(secret));
    await page.getByTestId('two-factor-confirm').click();

    await expect(page.getByTestId('recovery-codes').locator('li')).toHaveCount(8);
    await expect(page.getByTestId('two-factor-card')).toContainText('Activée');
    await expect(page.getByTestId('two-factor-secret')).toHaveCount(0);
});

test('sessions : révocation des autres appareils', async ({ browser }) => {
    const desktop = await browser.newContext();
    const phone = await browser.newContext({
        userAgent: 'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36',
    });
    const a = await desktop.newPage();
    const b = await phone.newPage();

    await loginAs(b, 'sessions@e2e.test');
    await loginAs(a, 'sessions@e2e.test');
    await a.goto('/compte/sessions');

    await expect(a.getByTestId('session-row')).toHaveCount(2);
    await expect(a.getByTestId('sessions-list')).toContainText('Android');
    await expect(a.getByTestId('current-session')).toHaveCount(1);

    await a.getByTestId('revoke-others').click();
    await a.getByTestId('sessions-password-dialog').getByLabel('Confirmez avec votre mot de passe').fill('E2e-Passw0rd-2026');
    await a.getByTestId('sessions-password-submit').click();
    await expect(a.getByText(/autre\(s\) appareil\(s\) déconnecté/)).toBeVisible();
    await expect(a.getByTestId('session-row')).toHaveCount(1);
    await expect(a.getByTestId('security-history')).toContainText('Autres sessions déconnectées');

    await b.goto('/espace');
    await expect(b).toHaveURL(/\/connexion$/);
    await expect(b.getByTestId('auth-status')).toContainText('session a été fermée');

    await desktop.close();
    await phone.close();
});
