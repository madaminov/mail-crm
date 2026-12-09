<script setup lang="ts">
import AppNav from '@/components/AppNav.vue';
import { FlashToast } from '@/components/ui/flash-toast';
</script>

<template>
    <div class="bg-canvas nav:flex min-h-dvh">
        <AppNav />
        <main class="nav:px-10 nav:pb-10 nav:pt-8 flex min-w-0 flex-1 flex-col gap-6 px-4 py-6">
            <slot />
        </main>
        <FlashToast />
    </div>
</template>
