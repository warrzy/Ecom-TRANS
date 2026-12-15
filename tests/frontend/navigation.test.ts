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
