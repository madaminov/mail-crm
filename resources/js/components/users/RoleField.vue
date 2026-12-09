<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { SegmentedControl } from '@/components/ui/segmented-control';
import type { UserRole } from '@/types';

defineProps<{
    /** false — роль менять нельзя (своя учётная запись) */
    editable?: boolean;
    error?: string;
}>();

const model = defineModel<UserRole>({ required: true });

const options: { value: UserRole; label: string }[] = [
    { value: 'user', label: 'Пользователь' },
    { value: 'admin', label: 'Администратор' },
];
</script>

<template>
    <fieldset class="flex flex-col gap-2">
        <legend class="text-ink-soft mb-2 text-[13px] font-semibold">Роль</legend>
        <SegmentedControl v-model="model" :options="options" label="Роль" :disabled="editable === false" class="grid grid-cols-2" />
        <p v-if="editable === false" class="text-muted text-[13px]">Свою роль изменить нельзя — это может сделать другой администратор.</p>
        <InputError :message="error" />
    </fieldset>
</template>
