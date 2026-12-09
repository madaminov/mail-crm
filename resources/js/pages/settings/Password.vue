<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref<InstanceType<typeof Input> | null>(null);
const currentPasswordInput = ref<InstanceType<typeof Input> | null>(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: (errors) => {
            if (errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }

            if (errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <Head title="Пароль" />

    <AppLayout>
        <SettingsLayout>
            <Card class="flex flex-col gap-5 p-6">
                <HeadingSmall title="Смена пароля" description="Используйте длинный случайный пароль." />

                <form class="flex flex-col gap-5" @submit.prevent="updatePassword">
                    <div class="flex flex-col gap-1.5">
                        <Label for="current_password">Текущий пароль</Label>
                        <Input
                            id="current_password"
                            ref="currentPasswordInput"
                            v-model="form.current_password"
                            type="password"
                            autocomplete="current-password"
                            :invalid="!!form.errors.current_password"
                        />
                        <InputError :message="form.errors.current_password" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="password">Новый пароль</Label>
                        <Input
                            id="password"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            :invalid="!!form.errors.password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="password_confirmation">Повторите пароль</Label>
                        <Input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" />
                        <InputError :message="form.errors.password_confirmation" />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button type="submit" :disabled="form.processing">Сохранить пароль</Button>
                        <Transition leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                            <p v-if="form.recentlySuccessful" role="status" class="text-muted text-sm">Сохранено.</p>
                        </Transition>
                    </div>
                </form>
            </Card>
        </SettingsLayout>
    </AppLayout>
</template>
