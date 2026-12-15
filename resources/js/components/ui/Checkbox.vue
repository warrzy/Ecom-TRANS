<script setup lang="ts">
const model = defineModel<boolean>({ default: false });
defineOptions({ inheritAttrs: false });
</script>

<template>
    <label class="flex cursor-pointer items-start gap-2.5 text-sm">
        <input
            v-bind="$attrs"
            v-model="model"
            type="checkbox"
            class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-input accent-[var(--primary)] dark:[color-scheme:dark]"
        />
        <span><slot /></span>
    </label>
</template>
