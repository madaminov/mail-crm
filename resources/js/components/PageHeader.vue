<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex min-w-0 flex-col gap-1.5">
            <h1 class="font-display text-ink nav:text-[30px] text-[26px] leading-tight font-semibold tracking-[-0.02em]">{{ title }}</h1>
            <p v-if="description" class="text-muted text-sm">{{ description }}</p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </header>
</template>
