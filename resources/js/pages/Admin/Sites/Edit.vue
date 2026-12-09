<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import PageHeader from '@/components/PageHeader.vue';
import SiteForm from '@/components/sites/SiteForm.vue';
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
import AppLayout from '@/layouts/AppLayout.vue';
import type { SiteFormData } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    site: SiteFormData & { id: number; leads_count: number };
    colors: string[];
}>();

const form = useForm<SiteFormData>({
    name: props.site.name,
    domain: props.site.domain,
    color: props.site.color,
    is_active: props.site.is_active,
});

const submit = () => form.put(route('admin.sites.update', { site: props.site.id }));

const deleting = ref(false);
const destroy = () =>
    router.delete(route('admin.sites.destroy', { site: props.site.id }), {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });

const plural = (n: number) => {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return 'заявка';
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return 'заявки';
    return 'заявок';
};
</script>

<template>
    <Head :title="`Сайт ${site.domain}`" />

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

        <PageHeader :title="site.domain" description="Название, домен, цвет метки и приём заявок." />

        <Card as="form" class="flex max-w-xl flex-col gap-6 p-6" @submit.prevent="submit">
            <SiteForm v-model:form="form" :colors="colors" with-status />
            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing">Сохранить</Button>
                <Button variant="secondary" :as="Link" :href="route('admin.sites.index')">Отмена</Button>
            </div>
        </Card>

        <Card as="section" class="flex max-w-xl flex-col gap-4 p-6">
            <HeadingSmall
                title="Удаление сайта"
                :description="`Вместе с сайтом будут удалены ${site.leads_count} ${plural(site.leads_count)} и доступы пользователей к нему. Чтобы просто перестать принимать заявки, отключите сайт.`"
            />
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="danger" class="self-start">Удалить сайт</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Удалить {{ site.domain }}?</DialogTitle>
                        <DialogDescription>
                            Будут удалены {{ site.leads_count }} {{ plural(site.leads_count) }}. Это действие нельзя отменить.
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
        </Card>
    </AppLayout>
</template>
