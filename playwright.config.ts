import { defineConfig, devices } from '@playwright/test';
import { E2E_ENV } from './tests/e2e/env';

const port = Number(process.env.E2E_PORT ?? 8010);
const baseURL = process.env.E2E_BASE_URL ?? `http://127.0.0.1:${port}`;

/**
 * Les tests E2E tournent contre `php artisan serve` et les assets compilés
 * (`npm run build` doit être exécuté avant ; `make test-e2e` le fait).
 */
export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: './tests/e2e/global-setup.ts',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    workers: process.env.CI ? 2 : undefined,
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : [['list']],
    use: {
        baseURL,
        locale: 'fr-FR',
        timezoneId: 'Africa/Ouagadougou',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
        {
            name: 'tablet',
            use: { ...devices['Desktop Chrome'], viewport: { width: 834, height: 1112 }, hasTouch: true },
            testMatch: /responsive.*\.spec\.ts/,
        },
        { name: 'mobile', use: { ...devices['Pixel 7'] }, testMatch: /responsive.*\.spec\.ts/ },
    ],
    webServer: process.env.E2E_BASE_URL
        ? undefined
        : {
              // --no-reload : transmet l'environnement E2E (base, cache, OTP) au serveur.
              command: `php artisan serve --no-reload --host=127.0.0.1 --port=${port}`,
              env: { ...(process.env as Record<string, string>), ...E2E_ENV },
              url: `${baseURL}/up`,
              reuseExistingServer: false,
              timeout: 60_000,
          },
});
