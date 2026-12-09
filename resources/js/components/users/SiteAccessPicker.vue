<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import type { SiteOption } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{
    sites: SiteOption[];
    /** Префикс id чекбоксов: на странице может быть несколько форм */
    idPrefix: string;
    error?: string;
}>();

const model = defineModel<number[]>({ required: true });

function toggle(id: number, checked: boolean) {
    model.value = checked ? [...model.value, id] : model.value.filter((siteId) => siteId !== id);
}
</script>

<template>
    <fieldset class="flex flex-col gap-1">
        <legend class="text-ink-soft mb-2 text-[13px] font-semibold">Доступ к сайтам</legend>

        <p v-if="!sites.length" class="text-muted text-sm">
            Сайтов пока нет.
            <Link :href="route('admin.sites.create')" class="text-accent hover:text-accent-hover font-medium">Добавить сайт</Link>
        </p>

        <label
            v-for="site in sites"
            :key="site.id"
            :for="`${idPrefix}-site-${site.id}`"
            class="border-line-soft hover:bg-surface-soft flex min-h-11 cursor-pointer items-center gap-3 rounded-[8px] border px-3 text-sm"
        >
            <Checkbox :id="`${idPrefix}-site-${site.id}`" :checked="model.includes(site.id)" @update:checked="toggle(site.id, $event)" />
            <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: site.color }" aria-hidden="true" />
            <span class="min-w-0 flex-1 truncate">{{ site.domain }}</span>
            <span v-if="!site.is_active" class="text-off text-xs">отключён</span>
        </label>

        <InputError :message="error" class="mt-1" />
    </fieldset>
</template>
