<script setup lang="ts">
import { cn } from '@/lib/utils';
import { nextTick, ref, watch } from 'vue';

const props = withDefaults(defineProps<{ length?: number; invalid?: boolean; label?: string }>(), {
    length: 6,
    invalid: false,
    label: 'Code à usage unique',
});
const model = defineModel<string>({ default: '' });
const emit = defineEmits<{ complete: [value: string] }>();
const inputs = ref<HTMLInputElement[]>([]);
const digits = ref<string[]>(Array.from({ length: props.length }, (_, i) => model.value[i] ?? ''));

watch(
    digits,
    (value) => {
        // Ne pas relire model.value : la prop du parent n'est mise à jour qu'au rendu suivant.
        const joined = value.join('');
        model.value = joined;
        if (joined.length === props.length) emit('complete', joined);
    },
    { deep: true },
);

// Synchronisation descendante : le parent peut vider le code (ex. après une erreur).
watch(
    () => model.value,
    (value) => {
        if (value === digits.value.join('')) return;
        digits.value = Array.from({ length: props.length }, (_, i) => value[i] ?? '');
        if (value === '') focus(0);
    },
);

function focus(index: number): void {
    void nextTick(() => inputs.value[Math.max(0, Math.min(props.length - 1, index))]?.focus());
}

function onInput(index: number, event: Event): void {
    const value = (event.target as HTMLInputElement).value.replace(/\D/g, '');
    if (value.length > 1) {
        fill(value, index);
        return;
    }
    digits.value[index] = value;
    if (value) focus(index + 1);
}

function fill(value: string, start = 0): void {
    value
        .slice(0, props.length - start)
        .split('')
        .forEach((d, i) => (digits.value[start + i] = d));
    focus(start + value.length);
}

function onKeydown(index: number, event: KeyboardEvent): void {
    if (event.key === 'Backspace' && !digits.value[index]) focus(index - 1);
    if (event.key === 'ArrowLeft') focus(index - 1);
    if (event.key === 'ArrowRight') focus(index + 1);
}

function onPaste(event: ClipboardEvent): void {
    event.preventDefault();
    fill((event.clipboardData?.getData('text') ?? '').replace(/\D/g, ''));
}
</script>

<template>
    <div role="group" :aria-label="label" class="flex justify-center gap-2" data-testid="otp-input">
        <input
            v-for="(digit, index) in digits"
            :key="index"
            :ref="
                (el) => {
                    if (el) inputs[index] = el as HTMLInputElement;
                }
            "
            :value="digit"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="6"
            :aria-label="`Chiffre ${index + 1} sur ${length}`"
            :aria-invalid="invalid || undefined"
            :class="
                cn(
                    'size-12 rounded-lg border border-input bg-card text-center text-lg font-semibold tabular-nums shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/40 sm:size-13',
                    invalid && 'border-destructive',
                )
            "
            @input="onInput(index, $event)"
            @keydown="onKeydown(index, $event)"
            @paste="onPaste"
            @focus="($event.target as HTMLInputElement).select()"
        />
    </div>
</template>
