import { fillRate } from '@/lib/departures';
import { isActive, visibleNavigation } from '@/lib/navigation';
import { describe, expect, it } from 'vitest';

const hrefs = (demo: boolean, auth: boolean) => visibleNavigation(demo, auth).flatMap((g) => g.items.map((i) => i.href));

describe('navigation', () => {
    it('hides demo-only entries when demo mode is off', () => {
        expect(hrefs(true, false)).toContain('/demo');
        expect(hrefs(false, false)).not.toContain('/demo');
        expect(hrefs(false, false)).toEqual(['/', '/feuille-de-route']);
    });

    it('shows the private space only to authenticated users', () => {
        expect(hrefs(false, false)).not.toContain('/espace');
        expect(hrefs(false, true)).toEqual(['/espace', '/compte/profil', '/compte/securite', '/compte/sessions', '/', '/feuille-de-route']);
    });

    it('shows company and platform entries only with their permission', () => {
        const granted = new Set(['company.view', 'members.view']);
        const items = visibleNavigation(false, true, (p) => granted.has(p)).flatMap((g) => g.items.map((i) => i.href));
        expect(items).toContain('/app');
        expect(items).toContain('/app/collaborateurs');
        expect(items).not.toContain('/app/roles');
        expect(items).not.toContain('/super-admin');

        const platform = visibleNavigation(false, true, (p) => p === 'platform.any' || p === 'platform.companies.view').flatMap((g) =>
            g.items.map((i) => i.href),
        );
        expect(platform).toEqual(expect.arrayContaining(['/super-admin', '/super-admin/compagnies']));
        expect(platform).not.toContain('/super-admin/demandes');
        expect(platform).not.toContain('/app');
    });

    it('matches space home pages exactly', () => {
        expect(isActive('/app', '/app/collaborateurs', true)).toBe(false);
        expect(isActive('/app', '/app', true)).toBe(true);
        expect(isActive('/app/collaborateurs', '/app/collaborateurs/12')).toBe(true);
    });

    it('detects the active entry, ignoring the query string', () => {
        expect(isActive('/demo', '/demo?agency=banfora')).toBe(true);
        expect(isActive('/', '/demo')).toBe(false);
        expect(isActive('/', '/')).toBe(true);
    });

    it('computes fill rates safely', () => {
        expect(fillRate(63, 70)).toBe(90);
        expect(fillRate(1, 3)).toBe(33.3);
        expect(fillRate(5, 0)).toBe(0);
    });
});
