import type { PageProps as InertiaPageProps } from '@inertiajs/core';
import type { AuthUser } from './auth';

export type { AuthUser, PhoneCountry } from './auth';

export interface AppShared {
    name: string;
    locale: string;
    timezone: string;
    currency: string;
    demo: boolean;
}

export interface TenancyCompany {
    uuid: string;
    name: string;
    role: string;
    support: boolean;
}

export interface TenancyShared {
    active: (TenancyCompany & { expires_at: string | null }) | null;
    companies: TenancyCompany[];
    /** Permissions effectives dans la compagnie active (« ressource.action »). */
    permissions: string[];
    platform: { role: string; role_label: string; permissions: string[] } | null;
}

export interface SharedProps extends InertiaPageProps {
    app: AppShared;
    auth: { user: AuthUser | null };
    tenancy: TenancyShared | null;
    flash: { success: string | null; error: string | null; status: string | null; warning: string | null };
}

export interface Country {
    code: string;
    label: string;
    currency: string;
    timezone: string;
    dial_code: string;
}

export type LoopStatus = 'done' | 'in_progress' | 'planned' | 'blocked';

export interface Loop {
    id: string;
    title: string;
    status: LoopStatus;
}

export interface DemoCompany {
    slug: string;
    name: string;
    country: string;
}

export interface DemoAgency {
    slug: string;
    name: string;
    city: string;
}

export interface DemoContext {
    is_demo: true;
    filters: { company: string; agency: string | null };
    companies: DemoCompany[];
    agencies: DemoAgency[];
    cities: string[];
    currency: string;
    generated_at: string;
}

export interface DashboardKpis {
    trips: number;
    tickets: number;
    revenue: number;
    fill_rate: number;
    buses_available: number;
    fleet_size: number;
    parcels_in_transit: number;
    tickets_delta: number;
    revenue_delta: number;
}

export type DepartureStatus = 'programme' | 'embarquement' | 'parti' | 'en_retard';

export interface Departure {
    id: string;
    time: string;
    departs_at: string;
    agency: string;
    agency_name: string;
    origin: string;
    destination: string;
    distance_km: number;
    fare: number;
    bus: string;
    capacity: number;
    booked: number;
    status: DepartureStatus;
}

export interface Activity {
    id: string;
    type: 'ticket' | 'departure' | 'parcel';
    title: string;
    description: string;
    at: string;
}

export interface SalesPoint {
    date: string;
    revenue: number;
    tickets: number;
}

export interface AgencySales {
    agency: string;
    name: string;
    city: string;
    revenue: number;
    tickets: number;
}

export interface TopRoute {
    route: string;
    origin: string;
    destination: string;
    tickets: number;
    trips: number;
    fill_rate: number;
}
