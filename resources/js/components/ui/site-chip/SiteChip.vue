<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = withDefaults(
    defineProps<{
        domain: string;
        color?: string | null;
        /** pill — с серой подложкой (таблицы), plain — только точка и текст */
        variant?: 'pill' | 'plain';
        class?: HTMLAttributes['class'];
    }>(),
    {
        color: '#71717A',
        variant: 'pill',
    },
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex max-w-full items-center gap-2 text-[13px] font-medium text-ink',
                variant === 'pill' && 'rounded-full bg-[#F3F3F8] px-2.5 py-1',
                props.class,
            )
        "
    >
        <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: color ?? '#71717A' }" aria-hidden="true" />
        <span class="truncate">{{ domain }}</span>
    </span>
</template>
