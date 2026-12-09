<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Дашборд" />

    <AppLayout>
        <PageHeader title="Дашборд" description="Статистика заявок появится здесь." />
    </AppLayout>
</template>
