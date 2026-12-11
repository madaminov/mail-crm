<script setup lang="ts">
import JsonView from '@/components/leads/JsonView.vue';
import { Avatar } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { CopyButton } from '@/components/ui/copy-button';
import { SiteChip } from '@/components/ui/site-chip';
import { useDateFormat } from '@/composables/useDateFormat';
import AppLayout from '@/layouts/AppLayout.vue';
import { flattenPayload } from '@/lib/flattenPayload';
import type { LeadDetails } from '@/types';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, Mail, Phone, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{
    lead: LeadDetails;
}>();

const { dateTime } = useDateFormat();

const title = computed(() => props.lead.name || props.lead.email || props.lead.phone || `Заявка №${props.lead.id}`);
const telHref = computed(() => (props.lead.phone ? 'tel:' + props.lead.phone.replace(/[^\d+]/g, '') : null));
const payloadFields = computed(() => flattenPayload(props.lead.payload));
const payloadText = computed(() => JSON.stringify(props.lead.payload, null, 2));

const backHref = ref('/leads');
onMounted(() => {
    backHref.value = sessionStorage.getItem('leads:index-url') || '/leads';
});

// После удаления возвращаемся в список с теми же фильтрами и страницей
const deleting = ref(false);
function destroy() {
    const query = Object.fromEntries(new URL(backHref.value, window.location.origin).searchParams);

    router.delete(route('leads.destroy', { lead: props.lead.id }), {
        data: query,
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });
}

const contacts = computed(() => [
    { label: 'Имя', value: props.lead.name },
    { label: 'Email', value: props.lead.email, href: props.lead.email ? `mailto:${props.lead.email}` : null },
    { label: 'Телефон', value: props.lead.phone, href: telHref.value, numeric: true },
    { label: 'Сайт', value: props.lead.site.domain },
]);

const technical = computed(() => [
    { label: 'ID заявки', value: String(props.lead.id) },
    { label: 'Получена', value: dateTime(props.lead.created_at) },
    { label: 'IP-адрес', value: props.lead.ip, mono: true },
    { label: 'User-Agent', value: props.lead.user_agent, mono: true },
]);
</script>

<template>
    <Head :title="`Заявка №${lead.id}`" />

    <AppLayout>
        <nav aria-label="Навигация" class="text-muted flex items-center gap-2 text-sm">
            <Link :href="backHref" class="text-accent hover:text-accent-hover inline-flex min-h-11 items-center gap-1.5 font-medium">
                <ChevronLeft class="size-4" aria-hidden="true" />
                Заявки
            </Link>
            <span aria-hidden="true">/</span>
            <span>№{{ lead.id }}</span>
        </nav>

        <Card as="header" class="flex flex-wrap items-center justify-between gap-5 p-6">
            <div class="flex min-w-0 items-center gap-4">
                <Avatar :name="lead.name" size="lg" class="size-14 text-xl" />
                <div class="flex min-w-0 flex-col gap-1.5">
                    <h1 class="font-display nav:text-[28px] text-[24px] font-semibold tracking-[-0.02em] break-words">{{ title }}</h1>
                    <div class="text-muted flex flex-wrap items-center gap-2.5 text-[13px]">
                        <SiteChip :domain="lead.site.domain" :color="lead.site.color" />
                        <span>Получена {{ dateTime(lead.created_at) }}</span>
                    </div>
                </div>
            </div>
            <div v-if="lead.email || telHref || lead.can.delete" class="flex flex-wrap gap-2">
                <Button v-if="lead.email" as="a" :href="`mailto:${lead.email}`" variant="secondary">
                    <Mail aria-hidden="true" />
                    Написать
                </Button>
                <Button v-if="telHref" as="a" :href="telHref">
                    <Phone aria-hidden="true" />
                    Позвонить
                </Button>
                <Dialog v-if="lead.can.delete">
                    <DialogTrigger as-child>
                        <Button variant="danger">
                            <Trash2 aria-hidden="true" />
                            Удалить
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Удалить заявку №{{ lead.id }}?</DialogTitle>
                            <DialogDescription>Заявка и её исходные данные будут удалены. Это действие нельзя отменить.</DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="secondary">Отмена</Button>
                            </DialogClose>
                            <Button variant="danger" :disabled="deleting" @click="destroy">Удалить</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </Card>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-6">
                <Card as="section" class="px-6 py-2" aria-labelledby="contacts-title">
                    <h2 id="contacts-title" class="mt-4 mb-2 text-[15px] font-semibold">Контакты</h2>
                    <dl class="grid grid-cols-[minmax(0,120px)_1fr] text-sm sm:grid-cols-[140px_1fr]">
                        <template v-for="item in contacts" :key="item.label">
                            <dt class="border-line-soft text-muted border-t py-3.5">{{ item.label }}</dt>
                            <dd class="border-line-soft min-w-0 border-t py-3.5 font-medium break-words" :class="item.numeric && 'tabular-nums'">
                                <a v-if="item.href" :href="item.href" class="text-accent hover:text-accent-hover">{{ item.value }}</a>
                                <template v-else>{{ item.value || '—' }}</template>
                            </dd>
                        </template>
                    </dl>
                </Card>

                <Card as="section" class="px-6 py-2" aria-labelledby="tech-title">
                    <h2 id="tech-title" class="mt-4 mb-2 text-[15px] font-semibold">Технические данные</h2>
                    <dl class="grid grid-cols-[minmax(0,120px)_1fr] text-sm sm:grid-cols-[140px_1fr]">
                        <template v-for="item in technical" :key="item.label">
                            <dt class="border-line-soft text-muted border-t py-3.5">{{ item.label }}</dt>
                            <dd
                                class="border-line-soft min-w-0 border-t py-3.5 break-words"
                                :class="item.mono && 'text-ink-soft font-mono text-[13px]'"
                            >
                                {{ item.value || '—' }}
                            </dd>
                        </template>
                    </dl>
                </Card>
            </div>

            <div class="flex min-w-0 flex-col gap-6">
                <Card as="section" class="px-6 py-2" aria-labelledby="fields-title">
                    <h2 id="fields-title" class="mt-4 mb-2 text-[15px] font-semibold">Все поля</h2>
                    <dl class="grid grid-cols-[minmax(0,140px)_1fr] text-sm sm:grid-cols-[minmax(0,200px)_1fr]">
                        <template v-for="field in payloadFields" :key="field.key">
                            <dt class="border-line-soft text-muted border-t py-3.5 pr-3 break-all">{{ field.key }}</dt>
                            <dd class="border-line-soft min-w-0 border-t py-3.5 font-medium break-words whitespace-pre-line">{{ field.value }}</dd>
                        </template>
                    </dl>
                </Card>

                <section class="rounded-card bg-nav min-w-0 overflow-hidden" aria-labelledby="json-title">
                    <div class="border-nav-active flex items-center justify-between gap-3 border-b py-2 pr-2 pl-5">
                        <h2 id="json-title" class="text-sm font-semibold text-white">Исходные данные (JSON)</h2>
                        <CopyButton
                            :text="payloadText"
                            label="Копировать"
                            variant="ghost"
                            class="bg-nav-card hover:bg-nav-active text-[#D4D4E2] hover:text-white"
                        />
                    </div>
                    <JsonView :value="lead.payload" />
                </section>
            </div>
        </div>
    </AppLayout>
</template>
