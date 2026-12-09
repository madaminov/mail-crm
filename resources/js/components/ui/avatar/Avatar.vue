<script setup lang="ts">
import { getInitials } from '@/composables/useInitials';
import { cn } from '@/lib/utils';
import { computed, type HTMLAttributes } from 'vue';
import { avatarVariant, type AvatarVariants } from '.';

const props = defineProps<{
    name?: string | null;
    size?: AvatarVariants['size'];
    tone?: AvatarVariants['tone'];
    class?: HTMLAttributes['class'];
}>();

const initials = computed(() => getInitials(props.name ?? '') || '—');
</script>

<template>
    <span :class="cn(avatarVariant({ size, tone }), props.class)" aria-hidden="true">{{ initials }}</span>
</template>
