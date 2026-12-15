<script setup lang="ts">
import { useSidebar } from '@/composables/useSidebar';
import { X } from '@lucide/vue';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import AppLogo from './AppLogo.vue';
import SidebarNav from './SidebarNav.vue';

const { mobileOpen, closeMobile } = useSidebar();
</script>

<template>
    <DialogRoot v-model:open="mobileOpen">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-night/60 backdrop-blur-[2px] data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 lg:hidden"
            />
            <DialogContent
                data-testid="mobile-nav"
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-sidebar shadow-2xl data-[state=closed]:animate-out data-[state=closed]:slide-out-to-left data-[state=open]:animate-in data-[state=open]:slide-in-from-left lg:hidden"
            >
                <div class="flex h-16 items-center justify-between border-b border-sidebar-border px-5">
                    <AppLogo inverted />
                    <DialogClose
                        class="touch-target -mr-2 flex items-center justify-center rounded-lg text-sidebar-foreground hover:bg-sidebar-accent"
                        aria-label="Fermer le menu"
                    >
                        <X class="size-5" aria-hidden="true" />
                    </DialogClose>
                </div>
                <DialogTitle class="sr-only">Menu de navigation</DialogTitle>
                <DialogDescription class="sr-only">Accès aux pages d'ECOM TRANS</DialogDescription>
                <div class="flex-1 overflow-y-auto px-3 py-6">
                    <SidebarNav @navigate="closeMobile" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
