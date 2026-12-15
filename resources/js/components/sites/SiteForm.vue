<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { SiteFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';

// Форма Inertia редактируется здесь напрямую — поэтому v-model, а не prop
const form = defineModel<InertiaForm<SiteFormData>>('form', { required: true });

defineProps<{
    colors: string[];
    /** Показывать переключатель «принимает заявки» (на создании сайт всегда активен) */
    withStatus?: boolean;
}>();

const colorNames: Record<string, string> = {
    '#4F46E5': 'Индиго',
    '#0F766E': 'Бирюзовый',
    '#C2410C': 'Оранжевый',
    '#BE185D': 'Малиновый',
    '#0369A1': 'Синий',
    '#7C3AED': 'Фиолетовый',
    '#71717A': 'Серый',
    '#15803D': 'Зелёный',
    '#B91C1C': 'Красный',
    '#A16207': 'Горчичный',
    '#0E7490': 'Голубой',
    '#A21CAF': 'Пурпурный',
    '#4D7C0F': 'Оливковый',
    '#334155': 'Графитовый',
};
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-1.5">
            <Label for="site-domain">Домен</Label>
            <Input
                id="site-domain"
                v-model="form.domain"
                placeholder="site-pro.ru"
                autocomplete="off"
                spellcheck="false"
                :invalid="!!form.errors.domain"
                aria-describedby="site-domain-hint"
            />
            <p id="site-domain-hint" class="text-muted text-[13px]">Без http:// и www — их уберём автоматически.</p>
            <InputError :message="form.errors.domain" />
        </div>

        <div class="flex flex-col gap-1.5">
            <Label for="site-name">Название</Label>
            <Input id="site-name" v-model="form.name" placeholder="Основной сайт" :invalid="!!form.errors.name" />
            <InputError :message="form.errors.name" />
        </div>

        <fieldset class="flex flex-col gap-2">
            <legend class="text-ink-soft mb-2 text-[13px] font-semibold">Цвет метки</legend>
            <div class="flex flex-wrap gap-2">
                <label
                    v-for="color in colors"
                    :key="color"
                    :title="colorNames[color] ?? color"
                    class="relative flex size-11 cursor-pointer items-center justify-center rounded-full"
                >
                    <input
                        v-model="form.color"
                        type="radio"
                        name="color"
                        :value="color"
                        class="peer sr-only"
                        :aria-label="colorNames[color] ?? color"
                    />
                    <span
                        :class="
                            cn(
                                'peer-focus-visible:ring-accent flex size-8 items-center justify-center rounded-full text-white ring-offset-2 transition peer-focus-visible:ring-2',
                                form.color === color && 'ring-ink ring-2',
                            )
                        "
                        :style="{ backgroundColor: color }"
                    >
                        <Check v-if="form.color === color" class="size-4" aria-hidden="true" />
                    </span>
                </label>
            </div>
            <InputError :message="form.errors.color" />
        </fieldset>

        <label v-if="withStatus" for="site-active" class="flex min-h-11 cursor-pointer items-start gap-3 text-sm">
            <Checkbox id="site-active" v-model:checked="form.is_active" class="mt-0.5" />
            <span class="flex flex-col gap-0.5">
                <span class="text-ink font-medium">Сайт принимает заявки</span>
                <span class="text-muted text-[13px]">Отключённый сайт получает ответ 401, уже полученные заявки остаются.</span>
            </span>
        </label>
    </div>
</template>
