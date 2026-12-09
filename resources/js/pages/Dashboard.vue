<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import AppLayout from '@/layouts/AppLayout.vue';
import { cn } from '@/lib/utils';
import { LEAD_FORMS, plural } from '@/lib/plural';
import type { DashboardStats, SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Globe, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    stats: DashboardStats;
    periods: { today: string; week: string; month: string };
    greeting: string;
    canManageSites: boolean;
}>();

const page = usePage<SharedData>();
const firstName = computed(() => page.props.auth.user.name.trim().split(/\s+/)[0]);

const cards = computed(() => [
    { key: 'today', label: 'Сегодня', value: props.stats.today, from: props.periods.today, accent: true },
    { key: 'week', label: 'За 7 дней', value: props.stats.week, from: props.periods.week, accent: false },
    { key: 'month', label: 'За 30 дней', value: props.stats.month, from: props.periods.month, accent: false },
]);

const leadsHref = (from: string) => route('leads.index', { from, to: props.periods.today });

// Столбики: высота относительно максимума, минимум 2px, чтобы нулевой день был виден
const CHART_HEIGHT = 150;
const maxDay = computed(() => Math.max(1, ...props.stats.days.map((day) => day.count)));
const bars = computed(() =>
    props.stats.days.map((day, index) => {
        const [, month, date] = day.date.split('-');

        return {
            ...day,
            label: `${date}.${month}`,
            isToday: index === props.stats.days.length - 1,
            height: Math.max(2, Math.round((day.count / maxDay.value) * CHART_HEIGHT)),
        };
    }),
);

const maxSite = computed(() => Math.max(1, ...props.stats.sites.map((site) => site.count)));
</script>

<template>
    <Head title="Дашборд" />

    <AppLayout>
        <PageHeader
            :title="`${greeting}, ${firstName}`"
            :description="canManageSites ? 'Сводка по заявкам со всех сайтов.' : 'Сводка по заявкам ваших сайтов.'"
        />

        <EmptyState
            v-if="!stats.sites.length && !stats.month"
            :icon="Globe"
            :title="canManageSites ? 'Сайтов пока нет' : 'Нет доступа к сайтам'"
            :description="
                canManageSites
                    ? 'Подключите первый сайт — заявки с него появятся здесь.'
                    : 'Администратор ещё не открыл вам доступ ни к одному сайту. Обратитесь к нему, чтобы видеть заявки.'
            "
            class="border-line bg-surface rounded-card border"
        >
            <Button v-if="canManageSites" :as="Link" :href="route('admin.sites.create')">
                <Plus aria-hidden="true" />
                Добавить сайт
            </Button>
        </EmptyState>

        <template v-else>
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(220px,100%),1fr))] gap-4" aria-label="Количество заявок">
                <li v-for="card in cards" :key="card.key">
                    <Link
                        :href="leadsHref(card.from)"
                        :class="
                            cn(
                                'rounded-card focus-visible:outline-accent flex flex-col gap-2.5 px-6 py-5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2',
                                card.accent ? 'bg-accent hover:bg-accent-hover text-white' : 'border-line bg-surface hover:border-field border',
                            )
                        "
                    >
                        <span :class="cn('text-[13px] font-medium', card.accent ? 'text-[#E0DEFF]' : 'text-muted')">{{ card.label }}</span>
                        <span class="font-display text-[40px] leading-none font-semibold tabular-nums">{{ card.value }}</span>
                        <span :class="cn('text-[13px]', card.accent ? 'text-[#E0DEFF]' : 'text-muted')">{{ plural(card.value, LEAD_FORMS) }}</span>
                    </Link>
                </li>
            </ul>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(420px,100%),1fr))] items-start gap-6">
                <Card as="section" class="flex flex-col gap-5 px-6 pt-5 pb-6" aria-labelledby="chart-title">
                    <h2 id="chart-title" class="text-[15px] font-semibold">Заявки за 7 дней</h2>

                    <ol class="border-line flex h-[200px] items-end gap-3 border-b">
                        <li v-for="bar in bars" :key="bar.date" class="flex flex-1 flex-col items-center gap-1.5">
                            <span class="text-ink-soft text-xs font-semibold tabular-nums" aria-hidden="true">{{ bar.count }}</span>
                            <span
                                :class="cn('w-full max-w-12 rounded-t-[6px]', bar.isToday ? 'bg-accent' : 'bg-[#C7C4FB]')"
                                :style="{ height: `${bar.height}px` }"
                                aria-hidden="true"
                            />
                            <span class="sr-only">
                                {{ bar.isToday ? 'Сегодня' : bar.label }}: {{ bar.count }} {{ plural(bar.count, LEAD_FORMS) }}
                            </span>
                        </li>
                    </ol>
                    <div class="-mt-3 flex gap-3" aria-hidden="true">
                        <span
                            v-for="bar in bars"
                            :key="bar.date"
                            :class="cn('flex-1 text-center text-xs', bar.isToday ? 'text-ink font-semibold' : 'text-[#6B6B7E]')"
                        >
                            {{ bar.label }}
                        </span>
                    </div>
                </Card>

                <Card as="section" class="flex flex-col gap-2 px-6 pt-5 pb-3" aria-labelledby="sites-title">
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 id="sites-title" class="text-[15px] font-semibold">По сайтам, 30 дней</h2>
                        <Link
                            v-if="canManageSites"
                            :href="route('admin.sites.index')"
                            class="text-accent hover:text-accent-hover text-[13px] font-medium"
                        >
                            Все сайты
                        </Link>
                    </div>

                    <ul>
                        <li v-for="site in stats.sites" :key="site.id" class="border-line-soft flex flex-col gap-2 border-t py-3">
                            <div class="flex items-center gap-2.5 text-sm">
                                <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: site.color }" aria-hidden="true" />
                                <span class="min-w-0 flex-1 truncate font-medium">
                                    {{ site.domain }}
                                    <span v-if="!site.is_active" class="text-off text-xs font-normal">отключён</span>
                                </span>
                                <span class="font-semibold tabular-nums">
                                    {{ site.count }}<span class="sr-only"> {{ plural(site.count, LEAD_FORMS) }}</span>
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[#F0F0F5]" aria-hidden="true">
                                <div
                                    class="h-1.5 rounded-full"
                                    :style="{ backgroundColor: site.color, width: `${Math.round((site.count / maxSite) * 100)}%` }"
                                />
                            </div>
                        </li>
                    </ul>
                </Card>
            </div>
        </template>
    </AppLayout>
</template>
