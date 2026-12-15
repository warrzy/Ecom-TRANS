<script setup lang="ts">
import type { AuthUser } from '@/types';
import { Link } from '@inertiajs/vue3';
import { LogOut, MonitorSmartphone, ShieldCheck, UserRound } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';

defineProps<{ user: AuthUser }>();
const item = 'flex w-full cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm outline-none select-none data-highlighted:bg-muted';
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            class="flex items-center gap-2 rounded-full p-0.5 outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :aria-label="`${user.initials} — menu du compte de ${user.full_name}`"
            data-testid="user-menu"
        >
            <img v-if="user.avatar_url" :src="user.avatar_url" alt="" class="size-8 rounded-full object-cover" />
            <span v-else class="flex size-8 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">{{
                user.initials
            }}</span>
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="8"
                class="z-50 w-60 rounded-lg border bg-popover p-1 text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0"
            >
                <DropdownMenuLabel class="px-2 py-2">
                    <p class="truncate text-sm font-medium">{{ user.full_name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ user.account_type_label }}</p>
                </DropdownMenuLabel>
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuItem as-child
                    ><Link href="/compte/profil" :class="item"><UserRound class="size-4 opacity-70" />Mon profil</Link></DropdownMenuItem
                >
                <DropdownMenuItem as-child
                    ><Link href="/compte/securite" :class="item"><ShieldCheck class="size-4 opacity-70" />Sécurité</Link></DropdownMenuItem
                >
                <DropdownMenuItem as-child
                    ><Link href="/compte/sessions" :class="item"
                        ><MonitorSmartphone class="size-4 opacity-70" />Sessions et appareils</Link
                    ></DropdownMenuItem
                >
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuItem as-child>
                    <Link href="/deconnexion" method="post" as="button" :class="item" data-testid="logout"
                        ><LogOut class="size-4 opacity-70" />Se déconnecter</Link
                    >
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
