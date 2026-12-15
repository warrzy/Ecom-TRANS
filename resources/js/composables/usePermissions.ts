import type { SharedProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Permissions effectives dans la compagnie active. Sert uniquement à adapter
 * l'interface : chaque action reste contrôlée par le serveur.
 */
export function usePermissions() {
    const page = usePage<SharedProps>();
    const permissions = computed(() => new Set(page.props.tenancy?.permissions ?? []));
    const platform = computed(() => new Set(page.props.tenancy?.platform?.permissions ?? []));

    const can = (permission: string): boolean => {
        // « platform.any » : tout rôle de plateforme (accès au tableau de bord /super-admin).
        if (permission === 'platform.any') return page.props.tenancy?.platform != null;
        return (permission.startsWith('platform.') ? platform.value : permissions.value).has(permission);
    };
    const canAny = (...list: string[]): boolean => list.some(can);

    return { can, canAny, activeCompany: computed(() => page.props.tenancy?.active ?? null) };
}
