import { formatCompact, formatDelta, formatMoney, formatNumber, formatPercent, formatRelative } from '@/lib/format';
import { describe, expect, it } from 'vitest';

const NNBSP = ' ';
const NBSP = ' ';

describe('format', () => {
    it('formats XOF in FCFA without decimals', () => {
        expect(formatMoney(1250000)).toBe(`1${NNBSP}250${NNBSP}000${NBSP}FCFA`);
        expect(formatMoney(7500.6)).toBe(`7${NNBSP}501${NBSP}FCFA`);
        expect(formatMoney(10, 'EUR')).toBe(`10${NBSP}EUR`);
    });

    it('formats compact values', () => {
        expect(formatCompact(950)).toBe('950');
        expect(formatCompact(45_000)).toBe(`45${NNBSP}k`);
        expect(formatCompact(1_250_000)).toBe(`1,3${NNBSP}M`);
        expect(formatCompact(2_000_000_000)).toBe(`2${NNBSP}Md`);
    });

    it('formats numbers, percents and deltas', () => {
        expect(formatNumber(1048)).toBe(`1${NNBSP}048`);
        expect(formatPercent(79.44)).toBe(`79,4${NNBSP}%`);
        expect(formatDelta(6.6)).toBe(`+6,6${NNBSP}%`);
        expect(formatDelta(-5)).toBe(`−5${NNBSP}%`);
        expect(formatDelta(0)).toBe(`0${NNBSP}%`);
    });

    it('formats relative times in French', () => {
        const now = new Date('2026-12-15T10:00:00Z');
        expect(formatRelative('2026-12-15T09:59:50Z', now)).toBe('à l’instant');
        expect(formatRelative('2026-12-15T09:55:00Z', now)).toBe('il y a 5 minutes');
        expect(formatRelative('2026-12-15T12:00:00Z', now)).toBe('dans 2 heures');
        expect(formatRelative('2026-12-14T10:00:00Z', now)).toBe('hier');
    });
});
