<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { useColorScheme, type ColorScheme } from '@/composables/useColorScheme';
import { Check, Monitor, Moon, Sun } from '@lucide/vue';
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';

const { scheme, isDark } = useColorScheme();
const options: { value: ColorScheme; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Clair', icon: Sun },
    { value: 'dark', label: 'Sombre', icon: Moon },
    { value: 'auto', label: 'Système', icon: Monitor },
];
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger as-child>
            <Button variant="ghost" size="icon" aria-label="Changer de thème" data-testid="theme-menu">
                <Moon v-if="isDark" aria-hidden="true" />
                <Sun v-else aria-hidden="true" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="8"
                class="z-50 min-w-40 rounded-lg border bg-popover p-1 text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
            >
                <DropdownMenuItem
                    v-for="option in options"
                    :key="option.value"
                    :data-testid="`theme-${option.value}`"
                    class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm outline-none select-none data-highlighted:bg-muted"
                    @select="scheme = option.value"
                >
                    <component :is="option.icon" class="size-4 text-muted-foreground" aria-hidden="true" />
                    <span class="flex-1">{{ option.label }}</span>
                    <Check v-if="scheme === option.value" class="size-4 text-primary" aria-hidden="true" />
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
