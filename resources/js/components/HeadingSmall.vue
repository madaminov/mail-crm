<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <header class="flex flex-col gap-1">
        <h2 class="text-ink text-base font-semibold">{{ title }}</h2>
        <p v-if="description" class="text-muted text-[13px]">{{ description }}</p>
    </header>
</template>
