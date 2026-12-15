/** Utilitaires purs pour les graphiques SVG (testés par Vitest). */

/** Borne supérieure « agréable » pour un axe : 87 → 100, 1 234 567 → 1 500 000 */
export function niceMax(value: number): number {
    if (value <= 0) return 1;
    const exponent = Math.floor(Math.log10(value));
    const fraction = value / 10 ** exponent;
    const niceFraction = fraction <= 1 ? 1 : fraction <= 1.5 ? 1.5 : fraction <= 2 ? 2 : fraction <= 2.5 ? 2.5 : fraction <= 5 ? 5 : 10;
    return niceFraction * 10 ** exponent;
}

export function ticks(max: number, count = 4): number[] {
    const step = max / count;
    return Array.from({ length: count + 1 }, (_, i) => Math.round(step * i));
}

export interface Point {
    x: number;
    y: number;
}

/** Projette une série dans une boîte width × height (origine en haut à gauche). */
export function project(values: number[], width: number, height: number, max = niceMax(Math.max(...values, 0))): Point[] {
    if (values.length === 0) return [];
    const stepX = values.length > 1 ? width / (values.length - 1) : 0;
    return values.map((v, i) => ({ x: i * stepX, y: height - (v / max) * height }));
}

/** Chemin lissé (Catmull-Rom → Bézier) passant par tous les points. */
export function smoothPath(points: Point[]): string {
    if (points.length === 0) return '';
    const [first] = points as [Point, ...Point[]];
    if (points.length === 1) return `M${first.x},${first.y}`;
    let d = `M${first.x},${first.y}`;
    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[i - 1] ?? points[i]!;
        const p1 = points[i]!;
        const p2 = points[i + 1]!;
        const p3 = points[i + 2] ?? p2;
        const c1x = p1.x + (p2.x - p0.x) / 6;
        const c1y = p1.y + (p2.y - p0.y) / 6;
        const c2x = p2.x - (p3.x - p1.x) / 6;
        const c2y = p2.y - (p3.y - p1.y) / 6;
        d += ` C${round(c1x)},${round(c1y)} ${round(c2x)},${round(c2y)} ${round(p2.x)},${round(p2.y)}`;
    }
    return d;
}

export function areaPath(points: Point[], height: number): string {
    if (points.length === 0) return '';
    const line = smoothPath(points);
    const last = points[points.length - 1]!;
    const first = points[0]!;
    return `${line} L${last.x},${height} L${first.x},${height} Z`;
}

/** Index du point le plus proche d'une abscisse (survol). */
export function nearestIndex(x: number, width: number, length: number): number {
    if (length <= 1) return 0;
    const step = width / (length - 1);
    return Math.min(length - 1, Math.max(0, Math.round(x / step)));
}

function round(n: number): number {
    return Math.round(n * 100) / 100;
}
