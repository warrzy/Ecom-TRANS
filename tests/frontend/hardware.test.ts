import { EscPosBuilder, columnsFor, encodeText } from '@/hardware/escpos';
import { SimulatedPrinter, previewText, receipt } from '@/hardware/devices';
import { KeyboardWedgeScanner, SimulatedScanner } from '@/hardware/scanner';
import { describe, expect, it, vi } from 'vitest';

describe('ESC/POS', () => {
    it('uses 32 columns on 58 mm and 48 on 80 mm paper', () => {
        expect(columnsFor(58)).toBe(32);
        expect(columnsFor(80)).toBe(48);
        expect(new EscPosBuilder(58).separator().build().length).toBe(5 + 32 + 1);
    });

    it('encodes French characters in CP858 and selects that code page', () => {
        expect(encodeText('Café à Bobo')).toEqual([0x43, 0x61, 0x66, 0x82, 0x20, 0x85, 0x20, 0x42, 0x6f, 0x62, 0x6f]);
        expect([...new EscPosBuilder().build()]).toEqual([0x1b, 0x40, 0x1b, 0x74, 19]);
    });

    it('aligns label and amount on one line without exceeding the paper width', () => {
        const text = previewText(new EscPosBuilder(58).columnsRow('Ouagadougou → Bobo-Dioulasso (car VIP)', '7 500 FCFA').build());
        const line = text.trimEnd();
        expect(line.length).toBe(32);
        expect(line.endsWith('7 500 FCFA')).toBe(true);
    });

    it('builds a receipt with QR code, cut and optional drawer kick', async () => {
        const printer = new SimulatedPrinter('caisse-1', 'Caisse 1', 58);
        await printer.print(
            receipt(
                58,
                'Reçu de caisse',
                [
                    { label: 'Billet', amount: 7500 },
                    { label: 'Bagage', amount: 1000 },
                ],
                'TRANSPRO:TK-001',
            ),
        );
        expect(printer.preview()).toContain('Reçu de caisse');
        expect(printer.preview()).toContain('TOTAL');
        expect(printer.preview()).toContain('8 500 FCFA');
        const job = printer.jobs[0]!;
        expect([...job.slice(-3)]).toEqual([0x1d, 0x56, 0x01]);
        expect(printer.drawerOpened()).toBe(false);

        await printer.print(new EscPosBuilder(58).openDrawer().build());
        expect(printer.drawerOpened()).toBe(true);
    });
});

describe('lecteurs de codes', () => {
    it('distinguishes a fast scanner burst from human typing', () => {
        const listeners: ((e: KeyboardEvent) => void)[] = [];
        const target = {
            addEventListener: (_: string, l: EventListener) => listeners.push(l as (e: KeyboardEvent) => void),
            removeEventListener: vi.fn(),
        };
        let clock = 0;
        const onScan = vi.fn();
        const scanner = new KeyboardWedgeScanner({ onScan }, target, () => clock);
        scanner.start();
        const press = (key: string, gap: number) => {
            clock += gap;
            listeners[0]!(new KeyboardEvent('keydown', { key }));
        };

        for (const k of 'TK-2026-0001') press(k, 10);
        press('Enter', 10);
        expect(onScan).toHaveBeenCalledWith('TK-2026-0001');

        for (const k of 'abcd') press(k, 200); // frappe humaine
        press('Enter', 200);
        expect(onScan).toHaveBeenCalledTimes(1);
    });

    it('simulates scans only while started', () => {
        const onScan = vi.fn();
        const scanner = new SimulatedScanner(onScan);
        expect(scanner.scan('X')).toBe(false);
        scanner.start();
        scanner.scan('COLIS-42');
        expect(onScan).toHaveBeenCalledWith('COLIS-42');
    });
});
