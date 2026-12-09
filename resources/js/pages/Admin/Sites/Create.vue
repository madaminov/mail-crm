<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import SiteForm from '@/components/sites/SiteForm.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SiteFormData } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

const props = defineProps<{
    colors: string[];
    defaultColor: string;
}>();

const form = useForm<SiteFormData>({
    name: '',
    domain: '',
    color: props.defaultColor,
    is_active: true,
});

const submit = () => form.post(route('admin.sites.store'));
</script>

<template>
    <Head title="Новый сайт" />

    <AppLayout>
        <nav aria-label="Навигация" class="-mb-2">
            <Link
                :href="route('admin.sites.index')"
                class="text-accent hover:text-accent-hover inline-flex min-h-11 items-center gap-1.5 text-sm font-medium"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
                Сайты
            </Link>
        </nav>

        <PageHeader title="Новый сайт" description="После сохранения появится API-ключ — он показывается один раз." />

        <Card as="form" class="flex max-w-xl flex-col gap-6 p-6" @submit.prevent="submit">
            <SiteForm v-model:form="form" :colors="colors" />
            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">Добавить сайт</Button>
                <Button variant="secondary" :as="Link" :href="route('admin.sites.index')">Отмена</Button>
            </div>
        </Card>
    </AppLayout>
</template>
