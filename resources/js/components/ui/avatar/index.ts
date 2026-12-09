import { cva, type VariantProps } from 'class-variance-authority';

export { default as Avatar } from './Avatar.vue';

export const avatarVariant = cva('inline-flex shrink-0 select-none items-center justify-center rounded-full font-semibold', {
    variants: {
        size: {
            sm: 'size-8 text-xs',
            md: 'size-9 text-[13px]',
            lg: 'size-12 text-base',
        },
        tone: {
            accent: 'bg-accent-tint text-accent-hover',
            nav: 'bg-[#3B3B57] text-white',
        },
    },
    defaultVariants: {
        size: 'sm',
        tone: 'accent',
    },
});

export type AvatarVariants = VariantProps<typeof avatarVariant>;
