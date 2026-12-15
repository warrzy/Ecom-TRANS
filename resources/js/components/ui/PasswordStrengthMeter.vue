<script setup lang="ts">
import { passwordStrength } from '@/lib/password';
import { cn } from '@/lib/utils';
import { Check, X } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{ password: string }>();
const strength = computed(() => passwordStrength(props.password));
const colors = ['bg-destructive', 'bg-destructive', 'bg-warning', 'bg-primary', 'bg-primary'];
</script>

<template>
    <div v-if="password.length" class="flex flex-col gap-2" data-testid="password-strength">
        <div class="flex items-center gap-2">
            <div class="grid flex-1 grid-cols-4 gap-1" aria-hidden="true">
                <span
                    v-for="i in 4"
                    :key="i"
                    :class="cn('h-1.5 rounded-full', i <= Math.max(strength.score, 1) ? colors[strength.score] : 'bg-muted')"
                />
            </div>
            <span class="w-20 text-right text-xs font-medium" aria-live="polite">{{ strength.label }}</span>
        </div>
        <ul class="grid grid-cols-2 gap-x-3 gap-y-1">
            <li
                v-for="check in strength.checks"
                :key="check.id"
                :class="cn('flex items-center gap-1.5 text-xs', check.ok ? 'text-success' : 'text-muted-foreground')"
            >
                <component :is="check.ok ? Check : X" class="size-3.5" aria-hidden="true" />
                {{ check.label }}
            </li>
        </ul>
    </div>
</template>
