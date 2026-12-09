<script setup lang="ts">
import { Button, type ButtonVariants } from '@/components/ui/button';
import { Check, Copy } from 'lucide-vue-next';
import { onBeforeUnmount, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        text: string;
        label?: string;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
    }>(),
    {
        label: 'Скопировать',
        variant: 'secondary',
        size: 'sm',
    },
);

const copied = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

async function copy() {
    try {
        await navigator.clipboard.writeText(props.text);
    } catch {
        // Запасной вариант для http без secure context
        const area = document.createElement('textarea');
        area.value = props.text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        area.remove();
    }

    copied.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => (copied.value = false), 2000);
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <Button type="button" :variant="variant" :size="size" @click="copy">
        <Check v-if="copied" aria-hidden="true" />
        <Copy v-else aria-hidden="true" />
        <span aria-live="polite">{{ copied ? 'Скопировано' : label }}</span>
    </Button>
</template>
