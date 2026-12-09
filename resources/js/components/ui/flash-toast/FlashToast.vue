<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

const page = usePage<SharedData>();

const message = ref<string | null>(null);
const kind = ref<'success' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | undefined;

function close() {
    message.value = null;
    clearTimeout(timer);
}

watch(
    () => page.props.flash,
    (flash) => {
        const text = flash?.error ?? flash?.success;

        if (!text) return;

        kind.value = flash?.error ? 'error' : 'success';
        message.value = text;
        clearTimeout(timer);
        timer = setTimeout(close, 5000);
    },
    { immediate: true },
);

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-end nav:inset-x-auto nav:bottom-6 nav:right-6">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="message"
                :role="kind === 'error' ? 'alert' : 'status'"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-card border border-line bg-surface py-3 pl-4 pr-2 shadow-[0_4px_16px_rgba(22,22,31,0.10)]"
            >
                <CircleCheck v-if="kind === 'success'" class="mt-0.5 size-[18px] shrink-0 text-success" aria-hidden="true" />
                <CircleAlert v-else class="mt-0.5 size-[18px] shrink-0 text-danger" aria-hidden="true" />
                <p class="flex-1 py-0.5 text-sm text-ink">{{ message }}</p>
                <button
                    type="button"
                    aria-label="Закрыть уведомление"
                    class="-my-1.5 flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-control text-muted hover:bg-off-bg hover:text-ink"
                    @click="close"
                >
                    <X class="size-4" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </div>
</template>
