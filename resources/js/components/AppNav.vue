<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Avatar } from '@/components/ui/avatar';
import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Globe, Inbox, LayoutGrid, LogOut, Menu, Users, X, type LucideIcon } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

interface NavLink {
    title: string;
    href: string;
    icon: LucideIcon;
    badge?: number | null;
}

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

// Роль приходит из HandleInertiaRequests (auth.user.role); доступ к данным проверяется на бэкенде
const isAdmin = computed(() => user.value.role === 'admin');
const roleLabel = computed(() => (isAdmin.value ? 'Администратор' : 'Пользователь'));

const workLinks = computed<NavLink[]>(() => [
    { title: 'Дашборд', href: '/dashboard', icon: LayoutGrid },
    { title: 'Заявки', href: '/leads', icon: Inbox, badge: page.props.leadsToday },
]);

const adminLinks: NavLink[] = [
    { title: 'Сайты', href: '/admin/sites', icon: Globe },
    { title: 'Пользователи', href: '/admin/users', icon: Users },
];

const currentPath = computed(() => page.url.split('?')[0]);
const isActive = (href: string) => currentPath.value === href || currentPath.value.startsWith(href + '/');

// На узких экранах меню сворачивается в выпадающую панель
const open = ref(false);
const stop = router.on('navigate', () => (open.value = false));
onBeforeUnmount(stop);

const linkClass = (href: string) =>
    cn(
        'rounded-control flex min-h-11 items-center gap-3 px-3 py-2.5 text-sm font-medium transition-colors',
        isActive(href) ? 'bg-nav-active text-white' : 'text-nav-text hover:bg-nav-card hover:text-white',
    );
</script>

<template>
    <aside class="bg-nav nav:sticky nav:top-0 nav:h-dvh nav:w-60 nav:shrink-0 text-[#E6E6EF]">
        <nav aria-label="Основное меню" class="nav:gap-7 nav:py-5 flex h-full flex-col px-3.5 py-3">
            <div class="flex items-center justify-between">
                <Link href="/dashboard" class="rounded-control px-2 py-1">
                    <AppLogo />
                </Link>
                <button
                    type="button"
                    class="rounded-control text-nav-text hover:bg-nav-card nav:hidden flex size-11 cursor-pointer items-center justify-center hover:text-white"
                    :aria-label="open ? 'Закрыть меню' : 'Открыть меню'"
                    :aria-expanded="open"
                    aria-controls="app-nav-panel"
                    @click="open = !open"
                >
                    <X v-if="open" class="size-5" aria-hidden="true" />
                    <Menu v-else class="size-5" aria-hidden="true" />
                </button>
            </div>

            <div id="app-nav-panel" :class="cn('nav:flex nav:p-0 flex-1 flex-col gap-7 pt-5 pb-2', open ? 'flex' : 'hidden')">
                <div class="flex flex-col gap-1">
                    <p class="text-nav-label px-3 pb-1.5 text-[11px] font-semibold tracking-[0.08em] uppercase">Работа</p>
                    <Link
                        v-for="item in workLinks"
                        :key="item.href"
                        :href="item.href"
                        :class="linkClass(item.href)"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                    >
                        <component :is="item.icon" class="size-[18px]" aria-hidden="true" />
                        <span class="flex-1">{{ item.title }}</span>
                        <span v-if="item.badge" class="bg-accent rounded-full px-2 py-0.5 text-xs font-semibold text-white">
                            {{ item.badge }}<span class="sr-only"> за сегодня</span>
                        </span>
                    </Link>
                </div>

                <div v-if="isAdmin" class="flex flex-col gap-1">
                    <p class="text-nav-label px-3 pb-1.5 text-[11px] font-semibold tracking-[0.08em] uppercase">Администрирование</p>
                    <Link
                        v-for="item in adminLinks"
                        :key="item.href"
                        :href="item.href"
                        :class="linkClass(item.href)"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                    >
                        <component :is="item.icon" class="size-[18px]" aria-hidden="true" />
                        <span>{{ item.title }}</span>
                    </Link>
                </div>

                <div class="nav:block hidden flex-1" />

                <div class="rounded-card bg-nav-card flex items-center gap-2.5 p-3">
                    <Link href="/settings/profile" class="rounded-control flex min-w-0 flex-1 items-center gap-2.5" title="Профиль">
                        <Avatar :name="user.name" size="md" tone="nav" />
                        <span class="flex min-w-0 flex-col gap-0.5">
                            <span class="truncate text-sm font-semibold text-white">{{ user.name }}</span>
                            <span class="text-xs text-[#A9A9C0]">{{ roleLabel }}</span>
                        </span>
                    </Link>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        aria-label="Выйти"
                        class="rounded-control hover:bg-nav-active flex size-11 shrink-0 cursor-pointer items-center justify-center text-[#A9A9C0] hover:text-white"
                    >
                        <LogOut class="size-[18px]" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </nav>
    </aside>
</template>
