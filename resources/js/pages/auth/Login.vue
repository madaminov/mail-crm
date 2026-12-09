<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthLayout title="Вход" description="Введите email и пароль от вашей учётной записи.">
        <Head title="Вход" />

        <div v-if="status" role="status" class="rounded-control bg-success-bg text-success px-4 py-3 text-sm font-medium">
            {{ status }}
        </div>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="flex flex-col gap-1.5">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="you@company.ru"
                    :invalid="!!form.errors.email"
                    class="h-12 text-[15px]"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-baseline justify-between">
                    <Label for="password">Пароль</Label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-accent hover:text-accent-hover text-[13px] font-medium"
                    >
                        Забыли пароль?
                    </Link>
                </div>
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="current-password"
                    :invalid="!!form.errors.password"
                    class="h-12 text-[15px]"
                />
                <InputError :message="form.errors.password" />
            </div>

            <label for="remember" class="text-ink-soft flex min-h-11 cursor-pointer items-center gap-2.5 text-sm">
                <Checkbox id="remember" v-model:checked="form.remember" />
                Запомнить меня
            </label>

            <Button type="submit" class="h-12 w-full text-[15px]" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Войти
            </Button>
        </form>
    </AuthLayout>
</template>
