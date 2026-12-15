import { useLocalStorage } from '@vueuse/core';
import { ref } from 'vue';

// État partagé au niveau du module : une seule sidebar par application.
const collapsed = useLocalStorage('ecomtrans-sidebar-collapsed', false);
const mobileOpen = ref(false);

export function useSidebar() {
    return {
        collapsed,
        mobileOpen,
        toggleCollapsed: () => {
            collapsed.value = !collapsed.value;
        },
        openMobile: () => {
            mobileOpen.value = true;
        },
        closeMobile: () => {
            mobileOpen.value = false;
        },
    };
}
