<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
    /** Лёгкая тень — только для важных панелей */
    elevated?: boolean;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div :class="cn('rounded-card border border-line bg-surface text-ink', elevated && 'shadow-[0_1px_2px_rgba(22,22,31,0.04),0_4px_16px_rgba(22,22,31,0.06)]', props.class)">
        <slot />
    </div>
</template>
