<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <p v-if="message" class="text-danger text-[13px]">{{ message }}</p>
</template>
