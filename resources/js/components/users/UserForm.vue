<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SiteOption, UserFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminNote from './AdminNote.vue';
import { siteIdsError } from './errors';
import RoleField from './RoleField.vue';
import SiteAccessPicker from './SiteAccessPicker.vue';

// Форма Inertia редактируется здесь напрямую — поэтому v-model, а не prop
const form = defineModel<InertiaForm<UserFormData>>('form', { required: true });

const siteError = computed(() => siteIdsError(form.value.errors));

withDefaults(
    defineProps<{
        sites: SiteOption[];
        /** Новый пользователь: пароль обязателен */
        creating?: boolean;
        canChangeRole?: boolean;
    }>(),
    { canChangeRole: true },
);
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-1.5">
            <Label for="user-name">Имя</Label>
            <Input id="user-name" v-model="form.name" autocomplete="off" :invalid="!!form.errors.name" />
            <InputError :message="form.errors.name" />
        </div>

        <div class="flex flex-col gap-1.5">
            <Label for="user-email">Email</Label>
            <Input
                id="user-email"
                v-model="form.email"
                type="email"
                autocomplete="off"
                spellcheck="false"
                placeholder="name@example.com"
                :invalid="!!form.errors.email"
            />
            <InputError :message="form.errors.email" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="flex flex-col gap-1.5">
                <Label for="user-password">{{ creating ? 'Пароль' : 'Новый пароль' }}</Label>
                <Input
                    id="user-password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    :invalid="!!form.errors.password"
                    aria-describedby="user-password-hint"
                />
                <p id="user-password-hint" class="text-muted text-[13px]">
                    {{ creating ? 'Не короче 10 символов. Передайте его пользователю.' : 'Оставьте пустым, чтобы не менять.' }}
                </p>
                <InputError :message="form.errors.password" />
            </div>
            <div class="flex flex-col gap-1.5">
                <Label for="user-password-confirmation">Повторите пароль</Label>
                <Input id="user-password-confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" />
            </div>
        </div>

        <RoleField v-model="form.role" :editable="canChangeRole" :error="form.errors.role" />

        <AdminNote v-if="form.role === 'admin'" />
        <SiteAccessPicker v-else v-model="form.site_ids" :sites="sites" id-prefix="user-form" :error="siteError" />
    </div>
</template>
