import { useColorMode } from '@vueuse/core';
import { computed } from 'vue';

export type ColorScheme = 'light' | 'dark' | 'auto';

/** Thème clair / sombre / système, persistant (clé partagée avec le script anti-flash de app.blade.php). */
export function useColorScheme() {
    const { store, state } = useColorMode({
        attribute: 'class',
        selector: 'html',
        storageKey: 'ecomtrans-color-scheme',
        initialValue: 'auto',
        modes: { light: '', dark: 'dark' },
    });

    const scheme = computed<ColorScheme>({
        get: () => store.value as ColorScheme,
        set: (value) => {
            store.value = value;
        },
    });

    const isDark = computed(() => state.value === 'dark');

    function toggle(): void {
        scheme.value = isDark.value ? 'light' : 'dark';
    }

    return { scheme, isDark, toggle };
}
