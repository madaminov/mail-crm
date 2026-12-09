<script setup lang="ts">
import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const page = usePage<SharedData>();
const user = page.props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Профиль" />

    <AppLayout>
        <SettingsLayout>
            <Card class="flex flex-col gap-5 p-6">
                <HeadingSmall title="Профиль" description="Имя и email для входа." />

                <form class="flex flex-col gap-5" @submit.prevent="submit">
                    <div class="flex flex-col gap-1.5">
                        <Label for="name">Имя</Label>
                        <Input id="name" v-model="form.name" required autocomplete="name" :invalid="!!form.errors.name" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="form.email" type="email" required autocomplete="username" :invalid="!!form.errors.email" />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at" class="text-ink-soft text-sm">
                        Email не подтверждён.
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="text-accent hover:text-accent-hover cursor-pointer font-medium"
                        >
                            Отправить письмо ещё раз
                        </Link>
                        <p v-if="status === 'verification-link-sent'" class="text-success mt-2 font-medium">Новая ссылка отправлена на ваш email.</p>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button type="submit" :disabled="form.processing">Сохранить</Button>
                        <Transition leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                            <p v-if="form.recentlySuccessful" role="status" class="text-muted text-sm">Сохранено.</p>
                        </Transition>
                    </div>
                </form>
            </Card>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
