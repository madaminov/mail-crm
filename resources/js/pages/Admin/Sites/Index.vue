<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import ApiKeyPanel from '@/components/sites/ApiKeyPanel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { useDateFormat } from '@/composables/useDateFormat';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SiteRow } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Globe, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    sites: SiteRow[];
    apiUrl: string;
}>();

const { short } = useDateFormat();

const columns: DataTableColumn[] = [
    { key: 'domain', label: 'Сайт', class: 'whitespace-nowrap' },
    { key: 'is_active', label: 'Статус' },
    { key: 'leads_30d', label: 'Заявок за 30 дней', class: 'whitespace-nowrap' },
    { key: 'last_lead_at', label: 'Последняя заявка', class: 'whitespace-nowrap' },
    { key: 'actions', label: 'Действия', class: 'whitespace-nowrap text-right' },
];

// Подтверждение перевыпуска ключа
const regenerating = ref<SiteRow | null>(null);
const processing = ref(false);
const dialogOpen = computed({
    get: () => regenerating.value !== null,
    set: (open) => {
        if (!open) regenerating.value = null;
    },
});

function regenerate() {
    if (!regenerating.value) return;

    router.post(
        route('admin.sites.regenerate-key', { site: regenerating.value.id }),
        {},
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => {
                processing.value = false;
                regenerating.value = null;
            },
        },
    );
}

const example = computed(() => {
    const domain = props.sites[0]?.domain ?? 'site-pro.ru';

    return `curl -X POST ${props.apiUrl} \\
  -H "Content-Type: application/json" \\
  -H "X-Api-Key: ВАШ_КЛЮЧ" \\
  -d '{"name":"Иван Иванов","email":"test@mail.ru","phone":"+7946664224","site":"${domain}"}'`;
});
</script>

<template>
    <Head title="Сайты" />

    <AppLayout>
        <PageHeader title="Сайты" description="Подключённые сайты и их API-ключи.">
            <Button :as="Link" :href="route('admin.sites.create')">
                <Plus aria-hidden="true" />
                Добавить сайт
            </Button>
        </PageHeader>

        <ApiKeyPanel />

        <DataTable :columns="columns" :rows="sites" min-width="860px">
            <template #cell-domain="{ row }">
                <div class="flex items-center gap-3">
                    <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: row.color }" aria-hidden="true" />
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <span class="font-semibold">{{ row.domain }}</span>
                        <span class="text-[13px] text-[#6B6B7E]">{{ row.name }}</span>
                    </div>
                </div>
            </template>

            <template #cell-is_active="{ row }">
                <Badge :variant="row.is_active ? 'success' : 'off'">{{ row.is_active ? 'Активен' : 'Отключён' }}</Badge>
            </template>

            <template #cell-leads_30d="{ row }">
                <span class="font-semibold tabular-nums">{{ row.leads_30d }}</span>
            </template>

            <template #cell-last_lead_at="{ row }">
                <span class="text-muted">{{ short(row.last_lead_at) }}</span>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-1.5">
                    <Button variant="secondary" size="sm" class="h-10" @click="regenerating = row">Перевыпустить ключ</Button>
                    <Button
                        variant="secondary"
                        size="sm"
                        class="h-10"
                        :as="Link"
                        :href="route('admin.sites.edit', { site: row.id })"
                        :aria-label="`Изменить ${row.domain}`"
                    >
                        Изменить
                    </Button>
                </div>
            </template>

            <template #mobile="{ row }">
                <div class="flex flex-col gap-3 px-4 py-4">
                    <div class="flex items-start gap-3">
                        <span class="mt-1.5 size-3 shrink-0 rounded-full" :style="{ backgroundColor: row.color }" aria-hidden="true" />
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span class="truncate font-semibold">{{ row.domain }}</span>
                            <span class="truncate text-[13px] text-[#6B6B7E]">{{ row.name }}</span>
                        </div>
                        <Badge :variant="row.is_active ? 'success' : 'off'">{{ row.is_active ? 'Активен' : 'Отключён' }}</Badge>
                    </div>
                    <p class="text-muted text-[13px]">
                        За 30 дней: <span class="text-ink font-semibold tabular-nums">{{ row.leads_30d }}</span> · последняя:
                        {{ short(row.last_lead_at) }}
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <Button variant="secondary" size="sm" class="h-10" @click="regenerating = row">Новый ключ</Button>
                        <Button
                            variant="secondary"
                            size="sm"
                            class="h-10"
                            :as="Link"
                            :href="route('admin.sites.edit', { site: row.id })"
                            :aria-label="`Изменить ${row.domain}`"
                        >
                            Изменить
                        </Button>
                    </div>
                </div>
            </template>

            <template #empty>
                <EmptyState :icon="Globe" title="Сайтов пока нет" description="Добавьте первый сайт — сразу после этого появится его API-ключ.">
                    <Button :as="Link" :href="route('admin.sites.create')">
                        <Plus aria-hidden="true" />
                        Добавить сайт
                    </Button>
                </EmptyState>
            </template>
        </DataTable>

        <Card as="section" class="flex flex-col gap-3 px-6 py-5" aria-labelledby="howto-title">
            <h2 id="howto-title" class="text-[15px] font-semibold">Как подключить сайт</h2>
            <p class="text-muted max-w-[720px] text-sm">
                Отправляйте заявку POST-запросом с сервера сайта. Ключ передаётся в заголовке <code class="font-mono text-[13px]">X-Api-Key</code> и
                не должен попадать в код страницы — иначе его увидит любой посетитель.
            </p>
            <pre class="rounded-control bg-nav m-0 overflow-x-auto px-5 py-4 font-mono text-[13px] leading-[1.7] text-[#D4D4E2]">{{ example }}</pre>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Перевыпустить ключ для {{ regenerating?.domain }}?</DialogTitle>
                    <DialogDescription>
                        Старый ключ сразу перестанет работать: пока на сайте не заменят ключ, заявки с него будут отклоняться.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="secondary">Отмена</Button>
                    </DialogClose>
                    <Button :disabled="processing" @click="regenerate">Перевыпустить</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
