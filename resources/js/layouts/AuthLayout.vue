<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const sample = [
    { name: 'Иван Иванов', site: 'site-pro.ru', color: '#8B87FF', offset: '' },
    { name: 'Анна Смирнова', site: 'shop-example.ru', color: '#2DD4BF', offset: 'ml-6' },
    { name: 'Дмитрий Козлов', site: 'landing-pro.ru', color: '#FB923C', offset: 'ml-12' },
];
</script>

<template>
    <div class="bg-canvas text-ink nav:flex-row flex min-h-dvh flex-col">
        <section
            class="bg-nav nav:flex-[1_1_0] nav:gap-12 nav:p-12 relative flex flex-col justify-between gap-6 overflow-hidden px-6 py-5 text-[#E6E6EF]"
        >
            <div class="border-nav-active nav:block absolute top-30 -right-30 hidden size-105 rounded-full border" aria-hidden="true" />
            <div class="border-nav-active nav:block absolute top-50 -right-10 hidden size-65 rounded-full border" aria-hidden="true" />

            <div class="relative">
                <AppLogo size="lg" />
            </div>

            <div class="nav:flex relative hidden max-w-115 flex-col gap-7">
                <p class="font-display text-[40px] leading-[1.1] font-semibold tracking-[-0.02em] text-balance text-white">
                    Заявки со всех сайтов в одном месте
                </p>
                <ul class="flex flex-col gap-2.5" aria-hidden="true">
                    <li
                        v-for="item in sample"
                        :key="item.site"
                        :class="['rounded-card border-nav-active bg-nav-card flex items-center gap-3 border px-4 py-3.5', item.offset]"
                    >
                        <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: item.color }" />
                        <span class="flex-1 text-sm font-medium text-white">{{ item.name }}</span>
                        <span class="text-[13px] text-[#A9A9C0]">{{ item.site }}</span>
                    </li>
                </ul>
            </div>

            <p class="text-nav-label nav:block relative hidden text-[13px]">Доступ выдаёт администратор.</p>
        </section>

        <section class="nav:flex-[1.4_1_0] nav:py-12 flex flex-1 items-center justify-center px-6 py-10">
            <div class="flex w-full max-w-100 flex-col gap-6">
                <div v-if="title || description" class="flex flex-col gap-2">
                    <h1 v-if="title" class="font-display text-[30px] font-semibold tracking-[-0.02em]">{{ title }}</h1>
                    <p v-if="description" class="text-muted text-sm">{{ description }}</p>
                </div>
                <slot />
            </div>
        </section>
    </div>
</template>
