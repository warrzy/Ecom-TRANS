import { passwordStrength } from '@/lib/password';
import { describe, expect, it } from 'vitest';

describe('passwordStrength', () => {
    it('returns an empty score for an empty password', () => {
        expect(passwordStrength('').score).toBe(0);
        expect(passwordStrength('').label).toBe('');
    });

    it('flags each server-side requirement', () => {
        const checks = Object.fromEntries(passwordStrength('abc').checks.map((c) => [c.id, c.ok]));
        expect(checks).toEqual({ length: false, lower: true, upper: false, digit: false });
    });

    it('caps short passwords and common words', () => {
        expect(passwordStrength('Ab1').score).toBeLessThanOrEqual(1);
        expect(passwordStrength('Ouagadougou2026').score).toBeLessThanOrEqual(2);
        // Critères remplis mais mot courant : « Moyen », jamais « Très faible ».
        expect(passwordStrength('Bonjour-Bamako-2026').label).toBe('Moyen');
        expect(passwordStrength('Azerty123456').score).toBeLessThanOrEqual(2);
    });

    it('rewards long, varied passwords', () => {
        expect(passwordStrength('Bonjour-Faso-2026').score).toBe(4);
        expect(passwordStrength('Bonjour-Faso-2026').label).toBe('Excellent');
        expect(passwordStrength('Rakieta2026x').score).toBe(2);
    });
});
