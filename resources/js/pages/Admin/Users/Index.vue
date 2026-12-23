<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Avatar } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { SiteChip } from '@/components/ui/site-chip';
import { useDateFormat } from '@/composables/useDateFormat';
import UserPanel from '@/components/users/UserPanel.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import type { SiteOption, UserRow } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps<{
    users: UserRow[];
    sites: SiteOption[];
    selectedId: number | null;
}>();

const selectedId = ref(props.selectedId);
watch(
    () => props.selectedId,
    (id) => (selectedId.value = id),
);

const selected = computed(() => props.users.find((user) => user.id === selectedId.value) ?? null);
const sitesById = computed(() => new Map(props.sites.map((site) => [site.id, site])));

const userSites = (user: UserRow) => user.site_ids.map((id) => sitesById.value.get(id)).filter((site): site is SiteOption => site !== undefined);

const { short, dateTime } = useDateFormat();

const panel = ref<HTMLElement | null>(null);

async function pick(user: UserRow) {
    selectedId.value = user.id;

    // Выбор держим в адресе, чтобы панель переживала обновление страницы
    router.get(route('admin.users.index', { user: user.id }), {}, { only: ['selectedId'], preserveState: true, preserveScroll: true, replace: true });

    // На узком экране панель под списком — прокручиваем к ней
    await nextTick();
    const rect = panel.value?.getBoundingClientRect();
    if (rect && rect.top > window.innerHeight - 80) {
        panel.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

const columns = 'nav:grid-cols-[minmax(0,2fr)_130px_minmax(0,2fr)_150px] grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2';
</script>

<template>
    <Head title="Пользователи" />

    <AppLayout>
        <PageHeader title="Пользователи" description="Роли и доступ к заявкам по доменам.">
            <Button :as="Link" :href="route('admin.users.create')">
                <Plus aria-hidden="true" />
                Добавить пользователя
            </Button>
        </PageHeader>

        <div class="flex flex-wrap items-start gap-6">
            <Card as="section" class="min-w-0 flex-[2_1_480px] overflow-hidden" aria-label="Список пользователей">
                <div
                    :class="cn(columns, 'bg-surface-soft nav:grid text-muted hidden px-5 py-3.5 text-xs font-semibold tracking-[0.04em] uppercase')"
                    aria-hidden="true"
                >
                    <span>Пользователь</span><span>Роль</span><span>Доступ к сайтам</span><span>Последний вход</span>
                </div>

                <ul>
                    <li v-for="user in users" :key="user.id" class="border-line-soft nav:first:border-t border-t first:border-t-0">
                        <button
                            type="button"
                            :aria-pressed="user.id === selectedId"
                            :class="
                                cn(
                                    columns,
                                    'focus-visible:outline-accent min-h-16 w-full cursor-pointer items-center px-5 py-3 text-left transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2',
                                    user.id === selectedId ? 'bg-[#F0EFFF]' : 'hover:bg-surface-soft',
                                )
                            "
                            @click="pick(user)"
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <Avatar :name="user.name" size="md" :class="user.id === selectedId && 'bg-surface'" />
                                <span class="flex min-w-0 flex-col gap-0.5">
                                    <span class="truncate text-sm font-semibold">
                                        {{ user.name }}
                                        <span v-if="user.is_self" class="text-muted font-normal">(вы)</span>
                                    </span>
                                    <span class="truncate text-[13px] text-[#6B6B7E]">{{ user.email }}</span>
                                </span>
                            </span>
                            <span>
                                <Badge :variant="user.role === 'admin' ? 'accent' : 'off'" :class="user.id === selectedId && 'bg-surface'">{{
                                    user.role_label
                                }}</Badge>
                            </span>
                            <span class="nav:col-span-1 col-span-2 flex flex-wrap gap-x-3 gap-y-1 text-[13px] text-[#33334A]">
                                <template v-if="user.role === 'admin'">Все сайты</template>
                                <template v-else-if="!userSites(user).length"><span class="text-muted">Нет доступа</span></template>
                                <template v-else>
                                    <SiteChip
                                        v-for="site in userSites(user)"
                                        :key="site.id"
                                        :domain="site.domain"
                                        :color="site.color"
                                        variant="plain"
                                    />
                                </template>
                            </span>
                            <span class="nav:col-span-1 col-span-2 text-[13px] text-[#33334A]">
                                <span class="nav:hidden text-muted">Последний вход: </span>
                                <time v-if="user.last_login_at" :datetime="user.last_login_at" :title="dateTime(user.last_login_at)">{{
                                    short(user.last_login_at)
                                }}</time>
                                <span v-else class="text-muted">не входил</span>
                            </span>
                        </button>
                    </li>
                </ul>
            </Card>

            <div ref="panel" class="min-w-0 flex-[1_1_340px] scroll-mt-4">
                <UserPanel v-if="selected" :key="selected.id" :user="selected" :sites="sites" />
            </div>
        </div>
    </AppLayout>
</template>
