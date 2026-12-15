/**
 * Estimation de robustesse côté client (indicative). La règle qui fait foi
 * est validée côté serveur : 10 caractères minimum, majuscule, minuscule,
 * chiffre, et vérification des fuites connues en production.
 */
export interface PasswordStrength {
    score: 0 | 1 | 2 | 3 | 4;
    label: string;
    checks: { id: string; label: string; ok: boolean }[];
}

const COMMON = ['password', 'motdepasse', 'azerty', 'qwerty', '123456', 'ecomtrans', 'ouagadougou', 'burkina', 'abidjan', 'bamako'];

export function passwordStrength(value: string): PasswordStrength {
    const checks = [
        { id: 'length', label: '10 caractères minimum', ok: value.length >= 10 },
        { id: 'lower', label: 'Une minuscule', ok: /[a-zà-ÿ]/.test(value) },
        { id: 'upper', label: 'Une majuscule', ok: /[A-ZÀ-Ý]/.test(value) },
        { id: 'digit', label: 'Un chiffre', ok: /\d/.test(value) },
    ];

    if (value.length === 0) return { score: 0, label: '', checks };

    let points = checks.filter((c) => c.ok).length;
    if (value.length >= 14) points += 1;
    if (/[^A-Za-z0-9À-ÿ]/.test(value)) points += 1;

    const lowered = value.toLowerCase();
    const weak = COMMON.some((w) => lowered.includes(w)) || /^(.)\1+$/.test(value) || /(0123|1234|2345|abcd)/i.test(value);
    // Mot courant ou suite évidente : au mieux « Moyen », même si les critères sont remplis.
    if (weak) points = Math.min(points, 4);
    if (!checks[0]!.ok) points = Math.min(points, 1);

    const score = Math.max(0, Math.min(4, points - 2)) as PasswordStrength['score'];
    const labels = ['Très faible', 'Faible', 'Moyen', 'Bon', 'Excellent'] as const;

    return { score, label: labels[score], checks };
}
