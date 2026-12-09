<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Inbox, type LucideIcon } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: LucideIcon;
        class?: HTMLAttributes['class'];
    }>(),
    {
        icon: () => Inbox,
    },
);
</script>

<template>
    <div :class="cn('flex flex-col items-center gap-3 px-6 py-14 text-center', props.class)">
        <span class="flex size-12 items-center justify-center rounded-full bg-accent-tint text-accent">
            <component :is="icon" class="size-[22px]" aria-hidden="true" />
        </span>
        <div class="flex max-w-sm flex-col gap-1">
            <p class="text-base font-semibold text-ink">{{ title }}</p>
            <p v-if="description" class="text-sm text-muted">{{ description }}</p>
        </div>
        <div v-if="$slots.default" class="mt-2">
            <slot />
        </div>
    </div>
</template>
