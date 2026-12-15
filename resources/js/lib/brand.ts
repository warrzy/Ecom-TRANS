import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Identité de marque (source : config/brand.php, partagée par Inertia). */
export interface Brand {
    name: string;
    publisher: string;
    signature: string;
    tagline: string;
}

export const DEFAULT_BRAND: Brand = {
    name: 'TRANSPRO',
    publisher: 'ECOM TOUCH',
    signature: 'par ECOM TOUCH',
    tagline: 'La gestion des compagnies de transport routier en Afrique de l’Ouest',
};

export function useBrand() {
    const page = usePage();
    return computed<Brand>(() => ({ ...DEFAULT_BRAND, ...((page.props as { brand?: Partial<Brand> }).brand ?? {}) }));
}
