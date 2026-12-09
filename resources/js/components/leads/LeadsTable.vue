<script setup lang="ts">
import { Avatar } from '@/components/ui/avatar';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { Pagination } from '@/components/ui/pagination';
import { SiteChip } from '@/components/ui/site-chip';
import { useDateFormat } from '@/composables/useDateFormat';
import type { LeadListItem, Paginated } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

defineProps<{
    leads: Paginated<LeadListItem>;
}>();

const { date, time, short } = useDateFormat();

const columns: DataTableColumn[] = [
    { key: 'created_at', label: 'Дата', class: 'whitespace-nowrap' },
    { key: 'site', label: 'Сайт', class: 'whitespace-nowrap' },
    { key: 'name', label: 'Имя' },
    { key: 'email', label: 'Email' },
    { key: 'phone', label: 'Телефон', class: 'whitespace-nowrap' },
    { key: 'open', label: 'Открыть', srOnly: true, class: 'w-14 py-1.5 pl-2' },
];
</script>

<template>
    <DataTable :columns="columns" :rows="leads.data" min-width="820px">
        <template #cell-created_at="{ row }">
            <div class="font-medium tabular-nums">{{ date(row.created_at) }}</div>
            <div class="text-xs text-[#6B6B7E] tabular-nums">{{ time(row.created_at) }}</div>
        </template>

        <template #cell-site="{ row }">
            <SiteChip :domain="row.site.domain" :color="row.site.color" />
        </template>

        <template #cell-name="{ row }">
            <Link :href="route('leads.show', { lead: row.id })" class="rounded-control hover:text-accent flex items-center gap-2.5">
                <Avatar :name="row.name" />
                <span class="font-medium whitespace-nowrap">{{ row.name || '—' }}</span>
            </Link>
        </template>

        <template #cell-email="{ row }">
            <span class="text-ink-soft">{{ row.email || '—' }}</span>
        </template>

        <template #cell-phone="{ row }">
            <span class="text-ink-soft tabular-nums">{{ row.phone || '—' }}</span>
        </template>

        <template #cell-open="{ row }">
            <Link
                :href="route('leads.show', { lead: row.id })"
                :aria-label="`Открыть заявку №${row.id}`"
                class="rounded-control hover:bg-off-bg hover:text-ink flex size-11 items-center justify-center text-[#6B6B7E]"
            >
                <ChevronRight class="size-[18px]" aria-hidden="true" />
            </Link>
        </template>

        <template #mobile="{ row }">
            <Link
                :href="route('leads.show', { lead: row.id })"
                class="hover:bg-surface-soft focus-visible:outline-accent flex items-center gap-3 px-4 py-3.5 focus-visible:outline-2 focus-visible:-outline-offset-2"
            >
                <Avatar :name="row.name" size="md" />
                <span class="flex min-w-0 flex-1 flex-col gap-1">
                    <span class="flex items-baseline justify-between gap-3">
                        <span class="truncate font-medium">{{ row.name || 'Без имени' }}</span>
                        <span class="shrink-0 text-xs text-[#6B6B7E] tabular-nums">{{ short(row.created_at) }}</span>
                    </span>
                    <span class="text-ink-soft truncate text-[13px]">{{ [row.email, row.phone].filter(Boolean).join(' · ') || '—' }}</span>
                    <SiteChip :domain="row.site.domain" :color="row.site.color" variant="plain" class="text-xs" />
                </span>
                <ChevronRight class="size-[18px] shrink-0 text-[#6B6B7E]" aria-hidden="true" />
            </Link>
        </template>

        <template #empty>
            <slot name="empty" />
        </template>

        <template #footer>
            <Pagination v-if="leads.total" :links="leads.links" :from="leads.from" :to="leads.to" :total="leads.total" />
        </template>
    </DataTable>
</template>
