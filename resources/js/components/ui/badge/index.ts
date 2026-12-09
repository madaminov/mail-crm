import { cva, type VariantProps } from 'class-variance-authority';

export { default as Badge } from './Badge.vue';

export const badgeVariants = cva('inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold', {
    variants: {
        variant: {
            success: 'bg-success-bg text-success',
            off: 'bg-off-bg text-off',
            accent: 'bg-accent-tint text-accent-hover',
            danger: 'bg-danger-tint text-danger',
            solid: 'bg-accent text-white',
        },
    },
    defaultVariants: {
        variant: 'off',
    },
});

export type BadgeVariants = VariantProps<typeof badgeVariants>;
