import { isActive, visibleNavigation } from '@/lib/navigation';
import { fillRate } from '@/lib/departures';
import { describe, expect, it } from 'vitest';

describe('navigation', () => {
    it('hides demo-only entries when demo mode is off', () => {
        const hrefs = (demo: boolean) => visibleNavigation(demo).flatMap((g) => g.items.map((i) => i.href));
        expect(hrefs(true)).toContain('/dashboard');
        expect(hrefs(false)).not.toContain('/dashboard');
        expect(hrefs(false)).toEqual(['/', '/feuille-de-route']);
    });

    it('detects the active entry, ignoring the query string', () => {
        expect(isActive('/dashboard', '/dashboard?agency=banfora')).toBe(true);
        expect(isActive('/', '/dashboard')).toBe(false);
        expect(isActive('/', '/')).toBe(true);
    });

    it('computes fill rates safely', () => {
        expect(fillRate(63, 70)).toBe(90);
        expect(fillRate(1, 3)).toBe(33.3);
        expect(fillRate(5, 0)).toBe(0);
    });
});
