<script setup lang="ts">
import { cn } from '@/lib/utils';
import { useVModel } from '@vueuse/core';
import { ref, type HTMLAttributes } from 'vue';

const props = defineProps<{
    defaultValue?: string | number;
    modelValue?: string | number | null;
    invalid?: boolean;
    class?: HTMLAttributes['class'];
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string | number): void;
}>();

const modelValue = useVModel(props, 'modelValue', emits, {
    passive: true,
    defaultValue: props.defaultValue,
});

const input = ref<HTMLInputElement | null>(null);

defineExpose({
    focus: () => input.value?.focus(),
});
</script>

<template>
    <input
        ref="input"
        v-model="modelValue"
        :aria-invalid="invalid || undefined"
        :class="
            cn(
                'block h-11 w-full rounded-control border border-field bg-surface px-3.5 text-sm text-ink transition-colors placeholder:text-muted/80 read-only:bg-surface-soft focus-visible:border-accent focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-accent disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-danger',
                props.class,
            )
        "
    />
</template>
