<script setup lang="ts" generic="T extends Record<string, any>">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';
import type { DataTableColumn } from '.';

const props = withDefaults(
    defineProps<{
        columns: DataTableColumn[];
        rows: T[];
        rowKey?: string;
        /** Минимальная ширина таблицы — шире неё появляется горизонтальная прокрутка */
        minWidth?: string;
        class?: HTMLAttributes['class'];
    }>(),
    {
        rowKey: 'id',
        minWidth: '760px',
    },
);

defineSlots<
    {
        empty?: () => unknown;
        footer?: () => unknown;
        /** Карточка строки для узких экранов (< 640px); без слота таблица прокручивается по горизонтали */
        mobile?: (props: { row: T }) => unknown;
    } & {
        [K in `cell-${string}`]?: (props: { row: T; value: unknown }) => unknown;
    }
>();

function display(value: unknown): string {
    return value === null || value === undefined || value === '' ? '—' : String(value);
}
</script>

<template>
    <section :class="cn('overflow-hidden rounded-card border border-line bg-surface', props.class)">
        <template v-if="rows.length">
            <ul v-if="$slots.mobile" class="sm:hidden">
                <li v-for="row in rows" :key="String(row[rowKey])" class="border-line-soft border-t first:border-t-0">
                    <slot name="mobile" :row="row" />
                </li>
            </ul>
            <div :class="cn('overflow-x-auto', $slots.mobile && 'hidden sm:block')">
            <table class="w-full border-collapse text-sm" :style="{ minWidth }">
                <thead>
                    <tr class="bg-surface-soft text-left text-xs font-semibold uppercase tracking-[0.04em] text-muted">
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :class="cn('px-4 py-3 font-semibold first:pl-5 last:pr-5', column.class)"
                        >
                            <span :class="column.srOnly && 'sr-only'">{{ column.label }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="String(row[rowKey])" class="border-t border-line-soft transition-colors hover:bg-[#FAFAFD]">
                        <td v-for="column in columns" :key="column.key" :class="cn('px-4 py-3 align-middle first:pl-5 last:pr-5', column.class)">
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                                {{ display(row[column.key]) }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        </template>
        <slot v-else name="empty" />
        <slot name="footer" />
    </section>
</template>
