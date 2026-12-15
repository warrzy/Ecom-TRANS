/**
 * Lecteurs de QR codes et codes-barres « douchette » (mode clavier) : ils
 * tapent très vite puis envoient Entrée. On distingue une lecture d'une
 * saisie humaine par l'écart entre frappes (< 50 ms par défaut).
 */
export interface ScannerOptions {
    maxInterKeyMs?: number;
    minLength?: number;
    onScan: (code: string) => void;
}

export interface BarcodeScanner {
    start(): void;
    stop(): void;
}

export class KeyboardWedgeScanner implements BarcodeScanner {
    private buffer = '';
    private last = 0;
    private readonly maxInterKeyMs: number;
    private readonly minLength: number;
    private readonly handler = (event: KeyboardEvent) => this.onKey(event);

    constructor(
        private readonly options: ScannerOptions,
        private readonly target: Pick<Window, 'addEventListener' | 'removeEventListener'> = window,
        private readonly now: () => number = () => performance.now(),
    ) {
        this.maxInterKeyMs = options.maxInterKeyMs ?? 50;
        this.minLength = options.minLength ?? 4;
    }

    start(): void {
        this.target.addEventListener('keydown', this.handler as EventListener);
    }

    stop(): void {
        this.target.removeEventListener('keydown', this.handler as EventListener);
        this.buffer = '';
    }

    private onKey(event: KeyboardEvent): void {
        const t = this.now();
        if (t - this.last > this.maxInterKeyMs) this.buffer = '';
        this.last = t;

        if (event.key === 'Enter') {
            if (this.buffer.length >= this.minLength) {
                event.preventDefault();
                this.options.onScan(this.buffer);
            }
            this.buffer = '';
            return;
        }
        if (event.key.length === 1) this.buffer += event.key;
    }
}

/** Simulateur : déclenche une lecture comme le ferait une douchette. */
export class SimulatedScanner implements BarcodeScanner {
    private active = false;

    constructor(private readonly onScan: (code: string) => void) {}

    start(): void {
        this.active = true;
    }

    stop(): void {
        this.active = false;
    }

    scan(code: string): boolean {
        if (this.active) this.onScan(code);
        return this.active;
    }
}
