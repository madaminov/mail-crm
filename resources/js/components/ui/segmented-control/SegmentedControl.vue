<script setup lang="ts" generic="T extends string | number">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
    options: { value: T; label: string }[];
    /** Подпись группы для экранных дикторов */
    label: string;
    class?: HTMLAttributes['class'];
}>();

const model = defineModel<T>({ required: true });

function onKeydown(event: KeyboardEvent, index: number) {
    const step = event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : event.key === 'ArrowLeft' || event.key === 'ArrowUp' ? -1 : 0;

    if (!step) return;

    event.preventDefault();
    const next = (index + step + props.options.length) % props.options.length;
    model.value = props.options[next].value;
    const buttons = (event.currentTarget as HTMLElement).parentElement?.querySelectorAll<HTMLButtonElement>('[role="radio"]');
    buttons?.[next]?.focus();
}
</script>

<template>
    <div role="radiogroup" :aria-label="label" :class="cn('inline-flex rounded-control border border-line bg-canvas p-1', props.class)">
        <button
            v-for="(option, index) in options"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="model === option.value"
            :tabindex="model === option.value ? 0 : -1"
            :class="
                cn(
                    'h-9 flex-1 cursor-pointer rounded-[6px] px-4 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-accent',
                    model === option.value ? 'bg-surface text-ink shadow-[0_1px_2px_rgba(22,22,31,0.08)]' : 'text-muted hover:text-ink',
                )
            "
            @click="model = option.value"
            @keydown="onKeydown($event, index)"
        >
            {{ option.label }}
        </button>
    </div>
</template>
