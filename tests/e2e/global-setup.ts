import { execSync } from 'node:child_process';
import { rmSync } from 'node:fs';
import { E2E_ENV } from './env';

export default function globalSetup(): void {
    const env = { ...process.env, ...E2E_ENV };
    execSync('php artisan migrate:fresh --seed --seeder=E2eSeeder --force', { env, stdio: 'inherit' });
    execSync('php artisan cache:clear', { env, stdio: 'inherit' });
    rmSync('storage/framework/otp-outbox', { recursive: true, force: true });
}
