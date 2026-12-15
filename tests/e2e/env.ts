/** Environnement isolé des tests E2E (base, cache et canal OTP dédiés). */
export const E2E_ENV: Record<string, string> = {
    DB_DATABASE: process.env.E2E_DB_DATABASE ?? 'ecomtrans_e2e',
    CACHE_PREFIX: 'ecomtrans_e2e_',
    REDIS_PREFIX: 'ecomtrans_e2e_',
    IDENTITY_OTP_DRIVER: 'file',
    IDENTITY_LOGIN_MAX_ATTEMPTS_PER_IP: '1000',
    IDENTITY_PASSWORD_CHECK_COMPROMISED: 'false',
    ECOMTRANS_DEMO_ENABLED: 'true',
    MAIL_MAILER: 'array',
};
