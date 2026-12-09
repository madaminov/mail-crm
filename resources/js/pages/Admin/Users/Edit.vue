<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import UserForm from '@/components/users/UserForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SiteOption, UserFormData, UserRow } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    user: UserRow;
    sites: SiteOption[];
}>();

const form = useForm<UserFormData>({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.role,
    site_ids: [...props.user.site_ids],
});

const submit = () =>
    form.put(route('admin.users.update', { user: props.user.id }), { onError: () => form.reset('password', 'password_confirmation') });

const deleting = ref(false);
const destroy = () =>
    router.delete(route('admin.users.destroy', { user: props.user.id }), {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });

const backHref = route('admin.users.index', { user: props.user.id });
</script>

<template>
    <Head :title="user.name" />

    <AppLayout>
        <nav aria-label="Навигация" class="-mb-2">
            <Link :href="backHref" class="text-accent hover:text-accent-hover inline-flex min-h-11 items-center gap-1.5 text-sm font-medium">
                <ChevronLeft class="size-4" aria-hidden="true" />
                Пользователи
            </Link>
        </nav>

        <PageHeader :title="user.name" description="Имя, email, пароль, роль и доступ к сайтам." />

        <Card as="form" class="flex max-w-xl flex-col gap-6 p-6" @submit.prevent="submit">
            <UserForm v-model:form="form" :sites="sites" :can-change-role="user.can.changeRole" />
            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">Сохранить</Button>
                <Button variant="secondary" :as="Link" :href="backHref">Отмена</Button>
            </div>
        </Card>

        <Card v-if="user.can.delete" as="section" class="flex max-w-xl flex-col gap-4 p-6">
            <HeadingSmall title="Удаление пользователя" description="Пользователь больше не сможет войти. Заявки сайтов останутся на месте." />
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="danger" class="self-start">Удалить пользователя</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Удалить {{ user.name }}?</DialogTitle>
                        <DialogDescription>Это действие нельзя отменить.</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose as-child>
                            <Button variant="secondary">Отмена</Button>
                        </DialogClose>
                        <Button variant="danger" :disabled="deleting" @click="destroy">Удалить</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Card>
    </AppLayout>
</template>
