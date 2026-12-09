<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const items = [
    { title: 'Профиль', href: '/settings/profile' },
    { title: 'Пароль', href: '/settings/password' },
];

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);
</script>

<template>
    <PageHeader title="Настройки" description="Ваш профиль и пароль." />

    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <nav aria-label="Разделы настроек" class="flex gap-1 lg:w-48 lg:flex-col">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                :aria-current="currentPath === item.href ? 'page' : undefined"
                :class="
                    cn(
                        'rounded-control flex h-11 items-center px-3 text-sm font-medium transition-colors',
                        currentPath === item.href ? 'bg-accent-tint text-accent-hover' : 'text-muted hover:bg-off-bg hover:text-ink',
                    )
                "
            >
                {{ item.title }}
            </Link>
        </nav>

        <div class="flex max-w-xl flex-1 flex-col gap-6">
            <slot />
        </div>
    </div>
</template>
