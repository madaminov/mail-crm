<script setup lang="ts">
import LeadFilters from '@/components/leads/LeadFilters.vue';
import LeadsTable from '@/components/leads/LeadsTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { useDateFormat } from '@/composables/useDateFormat';
import AppLayout from '@/layouts/AppLayout.vue';
import type { LeadFilters as Filters, LeadListItem, Paginated, SiteRef } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { SearchX } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    leads: Paginated<LeadListItem>;
    filters: Filters;
    sites: SiteRef[];
    lastLeadAt: string | null;
}>();

const { relative } = useDateFormat();

const hasFilters = computed(() => Object.values(props.filters).some((value) => value !== null));

// Запоминаем список с фильтрами, чтобы «Назад к заявкам» вернул на то же место
const page = usePage();
watch(
    () => page.url,
    (url) => sessionStorage.setItem('leads:index-url', url),
    { immediate: true },
);

function resetFilters() {
    router.get(route('leads.index'));
}
</script>

<template>
    <Head title="Заявки" />

    <AppLayout>
        <PageHeader title="Заявки" description="Все заявки с подключённых сайтов. Новые сверху.">
            <span v-if="lastLeadAt" class="text-muted flex items-center gap-2 text-[13px]">
                <span class="size-2 rounded-full bg-[#16A34A]" aria-hidden="true" />
                Последняя заявка {{ relative(lastLeadAt) }}
            </span>
        </PageHeader>

        <LeadFilters :filters="filters" :sites="sites" />

        <LeadsTable :leads="leads">
            <template #empty>
                <EmptyState v-if="hasFilters" :icon="SearchX" title="Ничего не найдено" description="Попробуйте изменить или сбросить фильтры.">
                    <Button variant="secondary" @click="resetFilters">Сбросить фильтры</Button>
                </EmptyState>
                <EmptyState
                    v-else
                    title="Заявок пока нет"
                    :description="
                        sites.length
                            ? 'Как только с сайта придёт заявка, она появится здесь.'
                            : 'Вам ещё не открыли доступ ни к одному сайту. Обратитесь к администратору.'
                    "
                />
            </template>
        </LeadsTable>
    </AppLayout>
</template>
