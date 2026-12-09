<script setup lang="ts">
import { Avatar } from '@/components/ui/avatar';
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
import type { SiteOption, UserFormData, UserRow } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AdminNote from './AdminNote.vue';
import { siteIdsError } from './errors';
import RoleField from './RoleField.vue';
import SiteAccessPicker from './SiteAccessPicker.vue';

const props = defineProps<{
    user: UserRow;
    sites: SiteOption[];
}>();

// Имя и email уходят без изменений: панель меняет только роль и доступы
const form = useForm<UserFormData>({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.role,
    site_ids: [...props.user.site_ids],
});

const siteError = computed(() => siteIdsError(form.errors));

const save = () =>
    form.put(route('admin.users.update', { user: props.user.id }), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => form.defaults(),
    });

const deleting = ref(false);
const destroy = () =>
    router.delete(route('admin.users.destroy', { user: props.user.id }), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });
</script>

<template>
    <Card as="section" class="flex flex-col gap-5 p-6" aria-labelledby="user-panel-title">
        <div class="flex items-center gap-3.5">
            <Avatar :name="user.name" size="lg" />
            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                <h2 id="user-panel-title" class="truncate text-lg font-semibold">{{ user.name }}</h2>
                <span class="truncate text-[13px] text-[#6B6B7E]">{{ user.email }}</span>
            </div>
            <Button
                variant="ghost"
                size="icon"
                :as="Link"
                :href="route('admin.users.edit', { user: user.id })"
                :aria-label="`Изменить имя, email и пароль: ${user.name}`"
                title="Имя, email и пароль"
            >
                <Pencil aria-hidden="true" />
            </Button>
        </div>

        <form class="flex flex-col gap-5" @submit.prevent="save">
            <RoleField v-model="form.role" :editable="user.can.changeRole" :error="form.errors.role" />

            <AdminNote v-if="form.role === 'admin'" />
            <SiteAccessPicker v-else v-model="form.site_ids" :sites="sites" id-prefix="panel" :error="siteError" />

            <p v-if="form.errors.name || form.errors.email" class="text-danger text-[13px]">
                {{ form.errors.name ?? form.errors.email }}
                <Link :href="route('admin.users.edit', { user: user.id })" class="text-accent font-medium">Исправить</Link>
            </p>

            <div class="flex flex-wrap gap-2 pt-1">
                <Button type="submit" class="flex-1" :disabled="form.processing || !form.isDirty">Сохранить</Button>

                <Dialog v-if="user.can.delete">
                    <DialogTrigger as-child>
                        <Button variant="danger" type="button">Удалить</Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Удалить {{ user.name }}?</DialogTitle>
                            <DialogDescription>
                                Пользователь больше не сможет войти. Заявки сайтов останутся на месте. Это действие нельзя отменить.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="secondary">Отмена</Button>
                            </DialogClose>
                            <Button variant="danger" :disabled="deleting" @click="destroy">Удалить</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
            <p v-if="!user.can.delete && user.is_self" class="text-muted -mt-2 text-[13px]">Свою учётную запись удалить нельзя.</p>
        </form>
    </Card>
</template>
