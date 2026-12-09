<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = withDefaults(
    defineProps<{
        /** Лёгкая тень — только для важных панелей */
        elevated?: boolean;
        /** HTML-тег карточки: div, section, header… */
        as?: string;
        class?: HTMLAttributes['class'];
    }>(),
    {
        as: 'div',
    },
);
</script>

<template>
    <component
        :is="as"
        :class="cn('rounded-card border border-line bg-surface text-ink', elevated && 'shadow-[0_1px_2px_rgba(22,22,31,0.04),0_4px_16px_rgba(22,22,31,0.06)]', props.class)"
    >
        <slot />
    </component>
</template>
