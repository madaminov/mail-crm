<script setup lang="ts">
import { useVModel } from '@vueuse/core';
import Input from './Input.vue';

const props = defineProps<{
    modelValue?: string | null;
    invalid?: boolean;
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string): void;
}>();

const value = useVModel(props, 'modelValue', emits, { passive: true });
</script>

<template>
    <Input v-model="value" type="date" :invalid="invalid" class="tabular-nums" />
</template>
