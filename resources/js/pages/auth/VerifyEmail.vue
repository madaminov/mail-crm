<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthLayout title="Подтвердите email" description="Перейдите по ссылке из письма, которое мы отправили на ваш адрес.">
        <Head title="Подтверждение email" />

        <div
            v-if="status === 'verification-link-sent'"
            role="status"
            class="rounded-control bg-success-bg text-success px-4 py-3 text-sm font-medium"
        >
            Новая ссылка отправлена на ваш email.
        </div>

        <form class="flex flex-col gap-3" @submit.prevent="submit">
            <Button type="submit" variant="secondary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" aria-hidden="true" />
                Отправить письмо ещё раз
            </Button>
            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="text-accent hover:text-accent-hover h-11 cursor-pointer text-sm font-medium"
                >Выйти</Link
            >
        </form>
    </AuthLayout>
</template>
