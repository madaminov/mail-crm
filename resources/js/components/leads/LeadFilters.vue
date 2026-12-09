<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DateInput, Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SelectInput } from '@/components/ui/select-input';
import type { LeadFilters, SiteRef } from '@/types';
import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

const props = defineProps<{
    filters: LeadFilters;
    sites: SiteRef[];
}>();

const form = reactive<LeadFilters>({ ...props.filters });

const siteOptions = computed(() => props.sites.map((site) => ({ value: site.id, label: site.domain })));
const hasFilters = computed(() => Object.values(form).some((value) => value !== null && value !== ''));

// Фильтры живут в query string: так их можно сохранить ссылкой и они переживают перезагрузку
function apply() {
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== null && value !== ''));

    router.get(route('leads.index'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['leads', 'filters'],
    });
}

const applyDebounced = useDebounceFn(apply, 350);

watch(() => form.q, applyDebounced);
watch(() => [form.site, form.from, form.to], apply);

function reset() {
    form.q = null;
    form.site = null;
    form.from = null;
    form.to = null;
}
</script>

<template>
    <form role="search" class="rounded-card border-line bg-surface flex flex-wrap items-end gap-3 border p-4" @submit.prevent="apply">
        <div class="flex min-w-0 flex-[3_1_260px] flex-col gap-1.5">
            <Label for="filter-q" class="text-muted text-xs">Поиск</Label>
            <div class="relative">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#7A7A8C]" aria-hidden="true" />
                <Input id="filter-q" v-model="form.q" type="search" placeholder="Имя, email или телефон" class="pl-9" autocomplete="off" />
            </div>
        </div>

        <div class="flex min-w-0 flex-[1_1_180px] flex-col gap-1.5">
            <Label for="filter-site" class="text-muted text-xs">Сайт</Label>
            <SelectInput id="filter-site" v-model="form.site" :options="siteOptions" placeholder="Все сайты" />
        </div>

        <div class="flex min-w-0 flex-[1_1_140px] flex-col gap-1.5">
            <Label for="filter-from" class="text-muted text-xs">С даты</Label>
            <DateInput id="filter-from" v-model="form.from" :max="form.to ?? undefined" />
        </div>

        <div class="flex min-w-0 flex-[1_1_140px] flex-col gap-1.5">
            <Label for="filter-to" class="text-muted text-xs">По дату</Label>
            <DateInput id="filter-to" v-model="form.to" :min="form.from ?? undefined" />
        </div>

        <Button type="button" variant="secondary" :disabled="!hasFilters" @click="reset">Сбросить</Button>
    </form>
</template>
