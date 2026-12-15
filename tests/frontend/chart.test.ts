import { areaPath, nearestIndex, niceMax, project, smoothPath, ticks } from '@/lib/chart';
import { describe, expect, it } from 'vitest';

describe('chart helpers', () => {
    it('rounds axis maxima to nice values', () => {
        expect(niceMax(0)).toBe(1);
        expect(niceMax(87)).toBe(100);
        expect(niceMax(1_234_567)).toBe(1_500_000);
        expect(niceMax(19_800_000)).toBe(20_000_000);
    });

    it('builds evenly spaced ticks', () => {
        expect(ticks(100, 4)).toEqual([0, 25, 50, 75, 100]);
    });

    it('projects values into the drawing box', () => {
        expect(project([0, 50, 100], 200, 100, 100)).toEqual([
            { x: 0, y: 100 },
            { x: 100, y: 50 },
            { x: 200, y: 0 },
        ]);
        expect(project([], 100, 100)).toEqual([]);
    });

    it('draws paths through the points', () => {
        const points = project([10, 20, 15], 100, 50, 20);
        expect(smoothPath(points).startsWith('M0,25')).toBe(true);
        expect(smoothPath(points).endsWith('100,12.5')).toBe(true);
        expect(areaPath(points, 50).endsWith('L100,50 L0,50 Z')).toBe(true);
        expect(smoothPath([])).toBe('');
    });

    it('finds the nearest point index', () => {
        expect(nearestIndex(-20, 100, 5)).toBe(0);
        expect(nearestIndex(49, 100, 5)).toBe(2);
        expect(nearestIndex(500, 100, 5)).toBe(4);
    });
});
