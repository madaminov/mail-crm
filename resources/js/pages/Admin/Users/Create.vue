<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import UserForm from '@/components/users/UserForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SiteOption, UserFormData } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

defineProps<{
    sites: SiteOption[];
}>();

const form = useForm<UserFormData>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'user',
    site_ids: [],
});

const submit = () => form.post(route('admin.users.store'), { onError: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Новый пользователь" />

    <AppLayout>
        <nav aria-label="Навигация" class="-mb-2">
            <Link
                :href="route('admin.users.index')"
                class="text-accent hover:text-accent-hover inline-flex min-h-11 items-center gap-1.5 text-sm font-medium"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
                Пользователи
            </Link>
        </nav>

        <PageHeader title="Новый пользователь" description="Регистрации нет — учётные записи создаёт администратор." />

        <Card as="form" class="flex max-w-xl flex-col gap-6 p-6" @submit.prevent="submit">
            <UserForm v-model:form="form" :sites="sites" creating />
            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">Добавить пользователя</Button>
                <Button variant="secondary" :as="Link" :href="route('admin.users.index')">Отмена</Button>
            </div>
        </Card>
    </AppLayout>
</template>
