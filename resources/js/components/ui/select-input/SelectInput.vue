<script setup lang="ts">
import { cn } from '@/lib/utils';
import { useVModel } from '@vueuse/core';
import { ChevronDown } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';
import type { SelectOption } from '.';

const props = defineProps<{
    modelValue?: string | number | null;
    options: SelectOption[];
    /** Текст пустого варианта, например «Все сайты» */
    placeholder?: string;
    invalid?: boolean;
    class?: HTMLAttributes['class'];
}>();

defineOptions({ inheritAttrs: false });

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string | number | null): void;
}>();

const value = useVModel(props, 'modelValue', emits, { passive: true });
</script>

<template>
    <div :class="cn('relative', props.class)">
        <select
            v-bind="$attrs"
            v-model="value"
            :aria-invalid="invalid || undefined"
            class="block h-11 w-full cursor-pointer appearance-none rounded-control border border-field bg-surface pl-3.5 pr-10 text-sm text-ink transition-colors focus-visible:border-accent focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-accent disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-danger"
        >
            <option v-if="placeholder !== undefined" :value="null">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <ChevronDown class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
    </div>
</template>
