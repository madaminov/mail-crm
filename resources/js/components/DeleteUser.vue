<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref<InstanceType<typeof Input> | null>(null);

const form = useForm({
    password: '',
});

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <Card class="flex flex-col gap-4 p-6">
        <HeadingSmall title="Удаление учётной записи" description="Учётная запись и все её данные будут удалены без возможности восстановления." />
        <Dialog>
            <DialogTrigger as-child>
                <Button variant="danger" class="self-start">Удалить учётную запись</Button>
            </DialogTrigger>
            <DialogContent>
                <form class="flex flex-col gap-5" @submit.prevent="deleteUser">
                    <DialogHeader>
                        <DialogTitle>Удалить учётную запись?</DialogTitle>
                        <DialogDescription>Действие необратимо. Введите пароль, чтобы подтвердить удаление.</DialogDescription>
                    </DialogHeader>

                    <div class="flex flex-col gap-1.5">
                        <Label for="delete-password">Пароль</Label>
                        <Input
                            id="delete-password"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            :invalid="!!form.errors.password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="secondary" @click="closeModal">Отмена</Button>
                        </DialogClose>
                        <Button type="submit" variant="danger" :disabled="form.processing">Удалить</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </Card>
</template>
