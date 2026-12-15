/**
 * Encodeur ESC/POS indépendant du métier (tickets, reçus, étiquettes colis).
 * Produit des octets envoyés tels quels à une imprimante thermique 58 mm
 * (32 colonnes) ou 80 mm (48 colonnes), par Bluetooth, USB ou réseau.
 * Les caractères français sont encodés en page de code CP858 (ESC t 19).
 */
export type PaperWidth = 58 | 80;
export type Align = 'left' | 'center' | 'right';

const ESC = 0x1b;
const GS = 0x1d;

/** Caractères accentués courants → CP858. Les autres non ASCII deviennent « ? ». */
const CP858: Record<string, number> = {
    Ç: 0x80,
    ü: 0x81,
    é: 0x82,
    â: 0x83,
    ä: 0x84,
    à: 0x85,
    ç: 0x87,
    ê: 0x88,
    ë: 0x89,
    è: 0x8a,
    ï: 0x8b,
    î: 0x8c,
    É: 0x90,
    ô: 0x93,
    ö: 0x94,
    û: 0x96,
    ù: 0x97,
    Ö: 0x99,
    Ü: 0x9a,
    á: 0xa0,
    í: 0xa1,
    ó: 0xa2,
    ú: 0xa3,
    ñ: 0xa4,
    À: 0xb7,
    Â: 0xb6,
    Ê: 0xd2,
    Ë: 0xd3,
    È: 0xd4,
    Î: 0xd7,
    Ï: 0xd8,
    Ô: 0xe2,
    Û: 0xea,
    Ù: 0xeb,
    '€': 0xd5,
    '°': 0xf8,
    '«': 0xae,
    '»': 0xaf,
};

export function columnsFor(width: PaperWidth): number {
    return width === 58 ? 32 : 48;
}

export function encodeText(text: string): number[] {
    const bytes: number[] = [];
    for (const char of text.normalize('NFC')) {
        const code = char.codePointAt(0) ?? 0x3f;
        if (code === 0x202f || code === 0xa0) bytes.push(0x20);
        else if (code < 0x80) bytes.push(code);
        else bytes.push(CP858[char] ?? 0x3f);
    }
    return bytes;
}

export class EscPosBuilder {
    private bytes: number[] = [];
    readonly columns: number;

    constructor(readonly width: PaperWidth = 80) {
        this.columns = columnsFor(width);
        this.init();
    }

    init(): this {
        this.bytes.push(ESC, 0x40, ESC, 0x74, 19); // réinitialisation + page de code CP858
        return this;
    }

    align(align: Align): this {
        this.bytes.push(ESC, 0x61, align === 'left' ? 0 : align === 'center' ? 1 : 2);
        return this;
    }

    bold(on = true): this {
        this.bytes.push(ESC, 0x45, on ? 1 : 0);
        return this;
    }

    /** Taille double (titres, numéro de siège). */
    size(double: boolean): this {
        this.bytes.push(GS, 0x21, double ? 0x11 : 0x00);
        return this;
    }

    text(line = ''): this {
        this.bytes.push(...encodeText(line), 0x0a);
        return this;
    }

    separator(char = '-'): this {
        return this.text(char.repeat(this.columns));
    }

    /** Libellé à gauche, valeur à droite (montants, horaires). Tronque si nécessaire. */
    columnsRow(left: string, right: string): this {
        const room = Math.max(this.columns - right.length - 1, 1);
        const label = left.length > room ? `${left.slice(0, room - 1)}…` : left;
        return this.text(label.padEnd(this.columns - right.length, ' ') + right);
    }

    /** QR code natif (GS ( k) : billet, colis, reçu. Taille de module 1 à 16. */
    qr(data: string, moduleSize = 6): this {
        const payload = encodeText(data);
        const length = payload.length + 3;
        this.bytes.push(GS, 0x28, 0x6b, 4, 0, 0x31, 0x41, 0x32, 0x00); // modèle 2
        this.bytes.push(GS, 0x28, 0x6b, 3, 0, 0x31, 0x43, Math.min(Math.max(moduleSize, 1), 16)); // taille
        this.bytes.push(GS, 0x28, 0x6b, 3, 0, 0x31, 0x45, 0x31); // correction M
        this.bytes.push(GS, 0x28, 0x6b, length & 0xff, (length >> 8) & 0xff, 0x31, 0x50, 0x30, ...payload); // données
        this.bytes.push(GS, 0x28, 0x6b, 3, 0, 0x31, 0x51, 0x30); // impression
        return this;
    }

    feed(lines = 3): this {
        this.bytes.push(ESC, 0x64, Math.min(lines, 255));
        return this;
    }

    cut(partial = true): this {
        this.bytes.push(GS, 0x56, partial ? 0x01 : 0x00);
        return this;
    }

    /** Impulsion d'ouverture du tiroir-caisse relié à l'imprimante (broche 2). */
    openDrawer(): this {
        this.bytes.push(ESC, 0x70, 0x00, 0x19, 0xfa);
        return this;
    }

    build(): Uint8Array {
        return Uint8Array.from(this.bytes);
    }
}
