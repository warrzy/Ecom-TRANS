import { expect, test } from './fixtures';
import { fillOtp, lastSmsCode, login, PASSWORD, TOTP_SECRET, totp } from './helpers';

test.describe('connexion', () => {
    test('connexion par e-mail puis déconnexion', async ({ page }) => {
        await login(page, 'voyageur@e2e.test');
        await expect(page).toHaveURL(/\/espace$/);
        await expect(page.getByTestId('space-title')).toContainText('Bonjour Voyageur');

        await page.getByTestId('user-menu').click();
        await page.getByTestId('logout').click();
        await expect(page).toHaveURL(/\/connexion$/);
        await expect(page.getByTestId('auth-status')).toContainText('Vous êtes déconnecté');

        await page.goto('/espace');
        await expect(page).toHaveURL(/\/connexion$/);
    });

    test('connexion par numéro de téléphone au format national', async ({ page }) => {
        await login(page, '70 00 00 10');
        await expect(page).toHaveURL(/\/espace$/);
    });

    test('mot de passe incorrect et compte inexistant donnent le même message', async ({ page }) => {
        await login(page, 'voyageur@e2e.test', 'Mauvais-Passw0rd');
        const message = page.getByRole('alert').filter({ hasText: 'Ces identifiants' });
        await expect(message).toBeVisible();

        await login(page, 'inconnu@e2e.test', 'Mauvais-Passw0rd');
        await expect(page.getByRole('alert').filter({ hasText: 'Ces identifiants ne correspondent à aucun compte actif.' })).toBeVisible();
    });

    test('compte suspendu', async ({ page }) => {
        await login(page, 'suspendu@e2e.test');
        await expect(page).toHaveURL(/\/compte-suspendu$/);
        await expect(page.getByTestId('account-suspended')).toBeVisible();
    });

    test('affichage et masquage du mot de passe', async ({ page }) => {
        await page.goto('/connexion');
        const field = page.getByRole('textbox', { name: 'Mot de passe', exact: true });
        await field.fill('secret');
        await expect(field).toHaveAttribute('type', 'password');
        await page.getByRole('button', { name: 'Afficher le mot de passe' }).click();
        await expect(field).toHaveAttribute('type', 'text');
    });

    test('double authentification TOTP', async ({ page }) => {
        await login(page, 'mfa@e2e.test');
        await expect(page).toHaveURL(/\/double-authentification$/);

        // La saisie du 6e chiffre envoie le formulaire automatiquement.
        await fillOtp(page, '000000');
        await expect(page.getByRole('alert').filter({ hasText: 'Code invalide' })).toBeVisible();

        await fillOtp(page, totp(TOTP_SECRET));
        await expect(page).toHaveURL(/\/espace$/);
    });
});

test('inscription voyageur avec indicateur de robustesse', async ({ page }) => {
    const email = `nouveau-${Date.now()}@e2e.test`;
    await page.goto('/inscription');
    await page.getByLabel('Prénom').fill('Aminata');
    await page.getByRole('textbox', { name: 'Nom', exact: true }).fill('Traoré');
    await page.getByLabel('Adresse e-mail').fill(email);
    await page.getByLabel('Pays de résidence').selectOption('ML');

    await page.getByRole('textbox', { name: 'Mot de passe', exact: true }).fill('faible');
    await expect(page.getByTestId('password-strength')).toContainText('Très faible');
    await page.getByRole('textbox', { name: 'Mot de passe', exact: true }).fill('Kanaga-Dogon-2026');
    await expect(page.getByTestId('password-strength')).toContainText('Excellent');
    await page.getByLabel('Confirmation').fill('Kanaga-Dogon-2026');

    await page.getByTestId('register-submit').click();
    await expect(page.getByRole('alert').filter({ hasText: "conditions d'utilisation" })).toBeVisible();

    await page.getByText("J'accepte les conditions").click();
    await page.getByTestId('register-submit').click();
    await expect(page).toHaveURL(/\/email\/verification$/);
    await expect(page.getByText(email)).toBeVisible();
});

test('mot de passe oublié par SMS', async ({ page }) => {
    await page.goto('/mot-de-passe/oublie');
    await page.getByLabel('E-mail ou téléphone').fill('+226 70 00 00 14');
    await page.getByTestId('forgot-submit').click();
    await expect(page).toHaveURL(/\/mot-de-passe\/code/);

    const code = await lastSmsCode('+22670000014');
    await fillOtp(page, code);
    await page.getByLabel('Nouveau mot de passe').fill('Nouveau-Faso-2027');
    await page.getByLabel('Confirmation').fill('Nouveau-Faso-2027');
    await page.getByTestId('reset-code-submit').click();
    await expect(page).toHaveURL(/\/connexion$/);
    await expect(page.getByTestId('auth-status')).toContainText('réinitialisé');

    await login(page, 'reset@e2e.test', 'Nouveau-Faso-2027');
    await expect(page).toHaveURL(/\/espace$/);
});

test.describe('invitations', () => {
    test('activation du compte au premier accès', async ({ page }) => {
        await page.goto('/invitations/e2e-invitation-valide');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Rejoindre Sahel Express');
        await page.getByLabel('Prénom').fill('Fatou');
        await page.getByRole('textbox', { name: 'Nom', exact: true }).fill('Diallo');
        await page.getByRole('textbox', { name: 'Mot de passe', exact: true }).fill('Guichet-Sahel-2026');
        await page.getByLabel('Confirmation').fill('Guichet-Sahel-2026');
        await page.getByText("J'accepte les conditions").click();
        await page.getByTestId('invitation-submit').click();
        await expect(page).toHaveURL(/\/espace$/);
        await expect(page.locator('#contenu').getByText('Sahel Express', { exact: true })).toBeVisible();
    });

    test('invitation expirée', async ({ page }) => {
        await page.goto('/invitations/e2e-invitation-expiree');
        await expect(page.getByTestId('invitation-invalid')).toContainText('a expiré');
    });
});

test('accès non authentifié aux pages privées', async ({ page }) => {
    for (const path of ['/espace', '/compte/profil', '/compte/securite', '/compte/sessions']) {
        await page.goto(path);
        await expect(page).toHaveURL(/\/connexion$/);
    }
    await expect(page.getByRole('textbox', { name: 'Mot de passe', exact: true })).toBeVisible();
    expect(PASSWORD).toBeTruthy();
});

test('inscription compagnie en trois étapes', async ({ page }) => {
    await page.goto('/inscription/compagnie');
    await expect(page.getByTestId('company-step-title')).toHaveText('Votre compagnie');

    await page.getByTestId('company-step-next').click();
    await expect(page.getByRole('alert').filter({ hasText: 'Ce champ est obligatoire.' }).first()).toBeVisible();

    await page.getByLabel('Nom commercial').fill('Kanaga Voyages');
    await page.getByLabel('Ville').fill('Mopti');
    await page.getByLabel('Pays du siège').selectOption('ML');
    await page.getByTestId('company-step-next').click();
    await expect(page.getByTestId('company-step-title')).toHaveText('Le responsable du compte');
    await expect(page.getByTestId('company-step-title')).toBeFocused();

    await page.getByLabel('Prénom').fill('Seydou');
    await page.getByRole('textbox', { name: 'Nom', exact: true }).fill('Coulibaly');
    await page.getByLabel('E-mail professionnel').fill(`kanaga-${Date.now()}@e2e.test`);
    await page.getByTestId('phone-country').selectOption('ML');
    await page
        .getByRole('textbox', { name: 'Téléphone' })
        .fill(`65 ${String(Date.now()).slice(-6, -4)} ${String(Date.now()).slice(-4, -2)} ${String(Date.now()).slice(-2)}`);
    await page.getByTestId('company-step-next').click();

    await expect(page.getByTestId('company-summary')).toContainText('Kanaga Voyages · Mopti, Mali');
    await page.getByRole('textbox', { name: 'Mot de passe', exact: true }).fill('Kanaga-Dogon-2026');
    await page.getByLabel('Confirmation').fill('Kanaga-Dogon-2026');
    await page.getByText("J'accepte les conditions").click();
    await page.getByTestId('register-company-submit').click();

    await expect(page).toHaveURL(/\/connexion$/);
    await expect(page.getByTestId('auth-status')).toContainText('Votre demande est enregistrée');
});

test('un numéro international enregistré n’affiche pas l’indicatif en double', async ({ page }) => {
    const { loginAs } = await import('./helpers');
    await loginAs(page, 'voyageur@e2e.test');
    await page.goto('/compte/profil');
    await expect(page.getByTestId('phone-country')).toHaveValue('BF');
    await expect(page.getByRole('textbox', { name: 'Téléphone' })).toHaveValue('70 00 00 10');
});
