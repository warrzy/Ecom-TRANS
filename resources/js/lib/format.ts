/**
 * Formatage localisé (fr) — montants en FCFA (XOF, sans décimales),
 * nombres, pourcentages et dates relatives.
 */
const LOCALE = 'fr-FR';
const NNBSP = ' ';

const integerFormatter = new Intl.NumberFormat(LOCALE, { maximumFractionDigits: 0 });

/** 1250000 → « 1 250 000 FCFA » */
export function formatMoney(amount: number, currency = 'XOF'): string {
    const symbol = currency === 'XOF' || currency === 'XAF' ? 'FCFA' : currency;
    return `${formatNumber(amount)} ${symbol}`;
}

/** Montant compact pour axes et cartes : 1 250 000 → « 1,3 M », 45 000 → « 45 k » */
export function formatCompact(value: number): string {
    const abs = Math.abs(value);
    if (abs >= 1_000_000_000) return `${trimDecimal(value / 1_000_000_000)}${NNBSP}Md`;
    if (abs >= 1_000_000) return `${trimDecimal(value / 1_000_000)}${NNBSP}M`;
    if (abs >= 1_000) return `${trimDecimal(value / 1_000)}${NNBSP}k`;
    return formatNumber(value);
}

export function formatNumber(value: number): string {
    return integerFormatter.format(Math.round(value)).replace(/\s/g, NNBSP);
}

export function formatPercent(value: number, digits = 1): string {
    return `${value.toLocaleString(LOCALE, { minimumFractionDigits: 0, maximumFractionDigits: digits })}${NNBSP}%`;
}

/** Variation signée : +12,4 % / −3 % */
export function formatDelta(value: number): string {
    const sign = value > 0 ? '+' : value < 0 ? '−' : '';
    return `${sign}${formatPercent(Math.abs(value))}`;
}

export function formatDate(iso: string, options: Intl.DateTimeFormatOptions = { day: '2-digit', month: 'short' }, timeZone?: string): string {
    return new Intl.DateTimeFormat(LOCALE, { ...options, ...(timeZone ? { timeZone } : {}) }).format(new Date(iso));
}

const rtf = new Intl.RelativeTimeFormat(LOCALE, { numeric: 'auto' });

/** « il y a 5 minutes », « dans 2 heures » */
export function formatRelative(iso: string, now: Date = new Date()): string {
    const seconds = Math.round((new Date(iso).getTime() - now.getTime()) / 1000);
    const abs = Math.abs(seconds);
    if (abs < 45) return 'à l’instant';
    if (abs < 3600) return rtf.format(Math.round(seconds / 60), 'minute');
    if (abs < 86400) return rtf.format(Math.round(seconds / 3600), 'hour');
    return rtf.format(Math.round(seconds / 86400), 'day');
}

function trimDecimal(value: number): string {
    return value.toLocaleString(LOCALE, { maximumFractionDigits: 1 });
}
