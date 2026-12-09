<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { PaginatorLink } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    links: PaginatorLink[];
    from: number | null;
    to: number | null;
    total: number;
}>();

// Laravel отдаёт ссылки в виде [назад, 1, 2, …, вперёд]
const prev = computed(() => props.links[0]);
const next = computed(() => props.links[props.links.length - 1]);
const pages = computed(() => props.links.slice(1, -1));

const box = 'flex h-11 min-w-11 items-center justify-center rounded-control px-2 text-sm';
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft px-5 py-3.5 text-[13px] text-muted">
        <span v-if="total">Показано {{ from }}–{{ to }} из {{ total }}</span>
        <span v-else>Нет записей</span>

        <nav v-if="pages.length > 1" aria-label="Страницы" class="flex flex-wrap gap-1.5">
            <component
                :is="prev?.url ? Link : 'span'"
                :href="prev?.url ?? undefined"
                preserve-scroll
                aria-label="Предыдущая страница"
                :aria-disabled="!prev?.url || undefined"
                :class="cn(box, 'border border-line', prev?.url ? 'text-ink hover:bg-surface-soft' : 'text-[#9A9AAE]')"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
            </component>

            <template v-for="(link, index) in pages" :key="index">
                <span v-if="!link.url" :class="cn(box, 'hidden min-w-8 sm:flex')" aria-hidden="true">…</span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :class="
                        cn(box, link.active ? 'bg-accent font-semibold text-white' : 'hidden border border-line text-ink hover:bg-surface-soft sm:flex')
                    "
                >
                    {{ link.label }}
                </Link>
            </template>

            <component
                :is="next?.url ? Link : 'span'"
                :href="next?.url ?? undefined"
                preserve-scroll
                aria-label="Следующая страница"
                :aria-disabled="!next?.url || undefined"
                :class="cn(box, 'border border-line', next?.url ? 'text-ink hover:bg-surface-soft' : 'text-[#9A9AAE]')"
            >
                <ChevronRight class="size-4" aria-hidden="true" />
            </component>
        </nav>
    </div>
</template>
