<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed, type HTMLAttributes, useId } from 'vue';

const props = defineProps<{
    label: string;
    error?: string | undefined;
    hint?: string;
    required?: boolean;
    class?: HTMLAttributes['class'];
    id?: string;
}>();

const generated = useId();
const fieldId = computed(() => props.id ?? `field-${generated}`);
const describedBy = computed(
    () => [props.hint ? `${fieldId.value}-hint` : null, props.error ? `${fieldId.value}-error` : null].filter(Boolean).join(' ') || undefined,
);
</script>

<template>
    <div :class="cn('flex flex-col gap-1.5', props.class)">
        <label :for="fieldId" class="text-sm font-medium">
            {{ label }}<span v-if="required" class="text-destructive" aria-hidden="true"> *</span>
        </label>
        <slot :id="fieldId" :described-by="describedBy" :invalid="!!error" />
        <p v-if="hint && !error" :id="`${fieldId}-hint`" class="text-xs text-muted-foreground">{{ hint }}</p>
        <p v-if="error" :id="`${fieldId}-error`" class="text-xs font-medium text-destructive" role="alert">{{ error }}</p>
    </div>
</template>
