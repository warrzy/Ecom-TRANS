import type { DepartureStatus } from '@/types';

export const departureStatuses: Record<DepartureStatus, { label: string; variant: 'default' | 'secondary' | 'highlight' | 'warning' | 'info' }> = {
    programme: { label: 'Programmé', variant: 'secondary' },
    embarquement: { label: 'Embarquement', variant: 'highlight' },
    parti: { label: 'Parti', variant: 'default' },
    en_retard: { label: 'En retard', variant: 'warning' },
};

export function fillRate(booked: number, capacity: number): number {
    return capacity > 0 ? Math.round((booked / capacity) * 1000) / 10 : 0;
}
