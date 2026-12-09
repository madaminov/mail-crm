<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    status: 403 | 404 | 500 | 503;
}>();

const messages: Record<number, { title: string; description: string }> = {
    403: { title: 'Нет доступа', description: 'У вас нет прав на эту страницу. Если доступ нужен, обратитесь к администратору.' },
    404: { title: 'Страница не найдена', description: 'Возможно, ссылка устарела или запись была удалена.' },
    500: { title: 'Ошибка сервера', description: 'Что-то пошло не так. Попробуйте обновить страницу чуть позже.' },
    503: { title: 'Ведутся работы', description: 'Сервис временно недоступен. Загляните через несколько минут.' },
};

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="message.title" />

    <main class="bg-canvas flex min-h-svh flex-col items-center justify-center gap-8 px-4 py-10">
        <Link :href="route('dashboard')" class="text-ink" aria-label="Mail CRM — на главную">
            <AppLogo class="text-ink!" />
        </Link>

        <Card elevated class="flex w-full max-w-md flex-col items-center gap-4 px-8 py-10 text-center">
            <p class="font-display text-accent text-[56px] leading-none font-semibold tabular-nums">{{ status }}</p>
            <h1 class="text-xl font-semibold">{{ message.title }}</h1>
            <p class="text-muted text-sm">{{ message.description }}</p>
            <Button :as="Link" :href="route('dashboard')" class="mt-2">На главную</Button>
        </Card>
    </main>
</template>
