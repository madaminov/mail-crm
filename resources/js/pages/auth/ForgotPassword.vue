<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout title="Восстановление пароля" description="Укажите email — мы пришлём ссылку для сброса пароля.">
        <Head title="Восстановление пароля" />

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
                    name="email"
                    autocomplete="username"
                    autofocus
                    placeholder="you@company.ru"
                    :invalid="!!form.errors.email"
                />
                <InputError :message="form.errors.email" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Отправить ссылку
            </Button>
        </form>

        <p class="text-muted text-center text-sm">
            <Link :href="route('login')" class="text-accent hover:text-accent-hover font-medium">Вернуться ко входу</Link>
        </p>
    </AuthLayout>
</template>
