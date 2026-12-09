import { cva, type VariantProps } from 'class-variance-authority';

export { default as Button } from './Button.vue';

export const buttonVariants = cva(
    'inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-control text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'bg-accent text-white hover:bg-accent-hover',
                secondary: 'border border-field bg-surface text-ink hover:bg-surface-soft hover:border-muted/40',
                danger: 'border border-danger/30 bg-surface text-danger hover:bg-danger-tint',
                ghost: 'text-muted hover:bg-off-bg hover:text-ink',
                link: 'h-auto! px-0! font-medium text-accent underline-offset-4 hover:text-accent-hover hover:underline',
            },
            size: {
                default: 'h-11 px-4',
                sm: 'h-9 px-3 text-[13px]',
                icon: 'size-11',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'default',
        },
    },
);

export type ButtonVariants = VariantProps<typeof buttonVariants>;
