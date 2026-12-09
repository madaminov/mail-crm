<script setup lang="ts">
import { Mail } from 'lucide-vue-next';

withDefaults(defineProps<{ size?: 'md' | 'lg' }>(), { size: 'md' });
</script>

<template>
    <span class="flex items-center gap-2.5 text-white">
        <span :class="['rounded-control bg-accent flex items-center justify-center', size === 'lg' ? 'size-9' : 'size-8']">
            <Mail :class="size === 'lg' ? 'size-5' : 'size-[18px]'" aria-hidden="true" />
        </span>
        <span :class="['font-display font-semibold tracking-[-0.01em]', size === 'lg' ? 'text-xl' : 'text-lg']">Mail CRM</span>
    </span>
</template>
