import { expect, test } from './fixtures';
import { fillOtp, loginAs, totp } from './helpers';

// Ni trace (instantanés DOM) ni vidéo pour ce scénario : elles contiendraient le secret TOTP
// et les codes de récupération de test. Les captures d'échec floutent [data-sensitive].
test.use({ trace: 'off', video: 'off' });

test('activation de la double authentification et codes de récupération', async ({ page }) => {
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
