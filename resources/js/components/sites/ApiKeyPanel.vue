<script setup lang="ts">
import { CopyButton } from '@/components/ui/copy-button';
import type { SharedData } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { KeyRound, X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const page = usePage<SharedData>();
const shown = ref<{ domain: string; key: string } | null>(null);

// Ключ приходит один раз. Забираем его в локальное состояние и сразу убираем
// из props страницы, чтобы он не сохранился в истории браузера (кнопка «Назад»).
watch(
    () => page.props.flash?.apiKey,
    (apiKey) => {
        if (!apiKey) return;

        shown.value = apiKey;
        router.replace({
            props: (props) => ({ ...props, flash: { ...(props.flash as object), apiKey: null } }),
            preserveScroll: true,
            preserveState: true,
        });
    },
    { immediate: true },
);

// Если браузер вернул страницу из bfcache (уход и «Назад»), ключ больше не показываем
const hideRestored = (event: PageTransitionEvent) => {
    if (event.persisted) shown.value = null;
};
onMounted(() => window.addEventListener('pageshow', hideRestored));
onBeforeUnmount(() => window.removeEventListener('pageshow', hideRestored));
</script>

<template>
    <section
        v-if="shown"
        aria-live="polite"
        aria-labelledby="api-key-title"
        class="rounded-card bg-surface flex flex-col gap-3.5 border border-[#C7C4FB] px-6 py-5 shadow-[0_8px_24px_rgba(79,70,229,0.08)]"
    >
        <div class="flex items-start gap-3.5">
            <span class="bg-accent-tint text-accent flex size-10 shrink-0 items-center justify-center rounded-[10px]">
                <KeyRound class="size-5" aria-hidden="true" />
            </span>
            <div class="flex flex-1 flex-col gap-1">
                <h2 id="api-key-title" class="text-[15px] font-semibold">API-ключ для {{ shown.domain }}</h2>
                <p class="text-muted text-sm">
                    Скопируйте ключ сейчас: после закрытия он больше не будет показан. Потерянный ключ можно только перевыпустить.
                </p>
            </div>
            <button
                type="button"
                aria-label="Закрыть"
                class="rounded-control hover:bg-off-bg hover:text-ink flex size-11 shrink-0 cursor-pointer items-center justify-center text-[#6B6B7E]"
                @click="shown = null"
            >
                <X class="size-[18px]" aria-hidden="true" />
            </button>
        </div>
        <div class="flex flex-wrap gap-2">
            <code
                class="rounded-control bg-nav flex min-h-11 flex-[1_1_320px] items-center overflow-x-auto px-3.5 font-mono text-[13px] whitespace-nowrap text-[#D4D4E2]"
                >{{ shown.key }}</code
            >
            <CopyButton :text="shown.key" size="default" />
        </div>
    </section>
</template>
