import type { Page } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { existsSync, readFileSync } from 'node:fs';
import { expect } from './fixtures';

export const PASSWORD = 'E2e-Passw0rd-2026';
export const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

/** TOTP RFC 6238 (SHA-1, 6 chiffres, pas de 30 s). */
export function totp(secret: string, offsetSteps = 0): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const char of secret.replace(/=+$/, '').toUpperCase()) bits += alphabet.indexOf(char).toString(2).padStart(5, '0');
    const key = Buffer.from(bits.match(/.{8}/g)!.map((b) => parseInt(b, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000) + offsetSteps));
    const hmac = createHmac('sha1', key).update(counter).digest();
    const offset = hmac[hmac.length - 1]! & 0xf;
    const code = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;
    return code.toString().padStart(6, '0');
}

/** Dernier code SMS envoyé (pilote OTP « file », développement/tests uniquement). */
export async function lastSmsCode(phoneE164: string): Promise<string> {
    const file = `storage/framework/otp-outbox/${phoneE164.replace('+', '')}.txt`;
    await expect.poll(() => existsSync(file), { timeout: 5000 }).toBe(true);
    return readFileSync(file, 'utf8').match(/\b(\d{6})\b/)![1]!;
}

export async function login(page: Page, identifier: string, password = PASSWORD, remember = false): Promise<void> {
    await page.goto('/connexion');
    await page.getByLabel('E-mail ou téléphone').fill(identifier);
    await page.getByRole('textbox', { name: 'Mot de passe', exact: true }).fill(password);
    if (remember) await page.getByLabel('Se souvenir de moi').check();
    await page.getByTestId('login-submit').click();
}

/** Connexion complète : attend l'arrivée sur l'espace privé avant de continuer. */
export async function loginAs(page: Page, identifier: string, password = PASSWORD): Promise<void> {
    await login(page, identifier, password);
    await expect(page).toHaveURL(/\/espace$/);
}

export async function fillOtp(page: Page, code: string): Promise<void> {
    await page.getByTestId('otp-input').locator('input').first().click();
    await page.keyboard.type(code);
}
