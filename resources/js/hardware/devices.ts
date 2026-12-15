import { EscPosBuilder, type PaperWidth } from './escpos';

/**
 * Contrats matériels indépendants du métier. Chaque transport (Bluetooth,
 * USB, réseau, plugin Capacitor natif) implémente ces interfaces ; les écrans
 * de vente n'en connaissent que l'abstraction. Les simulateurs servent aux
 * démonstrations et aux tests (aucun matériel n'est présenté comme branché).
 */
export type Connection = 'bluetooth' | 'usb' | 'network' | 'native' | 'simulator';

export interface ReceiptPrinter {
    readonly id: string;
    readonly name: string;
    readonly connection: Connection;
    readonly paperWidth: PaperWidth;
    print(job: Uint8Array): Promise<void>;
}

export interface PaymentTerminal {
    readonly id: string;
    readonly connection: Connection;
    /** Montant en XOF (entier). Renvoie la référence d'autorisation du TPE. */
    charge(amount: number, reference: string): Promise<{ approved: boolean; authorization?: string }>;
}

export class SimulatedPrinter implements ReceiptPrinter {
    readonly connection = 'simulator' as const;
    readonly jobs: Uint8Array[] = [];

    constructor(
        readonly id = 'simulateur',
        readonly name = 'Imprimante simulée',
        readonly paperWidth: PaperWidth = 80,
    ) {}

    async print(job: Uint8Array): Promise<void> {
        this.jobs.push(job);
    }

    /** Aperçu texte du dernier ticket (commandes ESC/POS retirées). */
    preview(index = this.jobs.length - 1): string {
        return previewText(this.jobs[index] ?? new Uint8Array());
    }

    drawerOpened(index = this.jobs.length - 1): boolean {
        const job = this.jobs[index];
        if (!job) return false;
        for (let i = 0; i < job.length - 1; i++) if (job[i] === 0x1b && job[i + 1] === 0x70) return true;
        return false;
    }
}

const COMMAND_LENGTHS: Record<number, number> = { 0x40: 2, 0x74: 3, 0x61: 3, 0x45: 3, 0x64: 3, 0x70: 5 };

/** Décode le texte imprimable d'un travail ESC/POS (CP858 → caractères affichables usuels). */
export function previewText(job: Uint8Array): string {
    const reverse = new Map<number, string>([
        [0x82, 'é'],
        [0x85, 'à'],
        [0x87, 'ç'],
        [0x88, 'ê'],
        [0x8a, 'è'],
        [0x93, 'ô'],
        [0x97, 'ù'],
        [0x90, 'É'],
        [0xd5, '€'],
        [0xf8, '°'],
    ]);
    let out = '';
    for (let i = 0; i < job.length; i++) {
        const b = job[i]!;
        if (b === 0x1b) {
            i += (COMMAND_LENGTHS[job[i + 1] ?? 0] ?? 2) - 1;
        } else if (b === 0x1d) {
            const cmd = job[i + 1];
            if (cmd === 0x28) {
                const len = (job[i + 3] ?? 0) + ((job[i + 4] ?? 0) << 8);
                i += 4 + len;
            } else i += 2;
        } else if (b === 0x0a) out += '\n';
        else out += b < 0x80 ? String.fromCharCode(b) : (reverse.get(b) ?? '?');
    }
    return out;
}

/** Exemple de ticket de caisse générique (montants XOF entiers). */
export function receipt(width: PaperWidth, title: string, lines: { label: string; amount: number }[], qrData?: string): Uint8Array {
    const fmt = (n: number) => `${new Intl.NumberFormat('fr-FR').format(n).replace(/[\u202f\u00a0]/g, ' ')} FCFA`;
    const b = new EscPosBuilder(width)
        .align('center')
        .bold()
        .size(true)
        .text('TRANSPRO')
        .size(false)
        .bold(false)
        .text(title)
        .separator()
        .align('left');
    for (const line of lines) b.columnsRow(line.label, fmt(line.amount));
    b.separator()
        .bold()
        .columnsRow('TOTAL', fmt(lines.reduce((s, l) => s + l.amount, 0)))
        .bold(false);
    if (qrData) b.align('center').qr(qrData);
    return b.feed(3).cut().build();
}
