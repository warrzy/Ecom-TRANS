import { cva, type VariantProps } from 'class-variance-authority';

export const buttonVariants = cva(
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg text-sm font-medium whitespace-nowrap transition-all outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=size-])]:size-4',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground shadow-xs hover:bg-primary/90',
                highlight: 'bg-highlight text-highlight-foreground shadow-xs hover:bg-highlight/90',
                destructive: 'bg-destructive text-destructive-foreground shadow-xs hover:bg-destructive/90',
                outline: 'border bg-card shadow-xs hover:bg-muted',
                secondary: 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
                ghost: 'hover:bg-muted hover:text-foreground',
                link: 'text-primary underline-offset-4 hover:underline',
            },
            size: {
                default: 'h-9 px-4 py-2',
                sm: 'h-8 gap-1.5 px-3 text-xs',
                lg: 'h-11 px-6 text-base',
                icon: 'size-9',
                'icon-sm': 'size-8',
            },
        },
        defaultVariants: { variant: 'default', size: 'default' },
    },
);

export type ButtonVariants = VariantProps<typeof buttonVariants>;

export const badgeVariants = cva(
    'inline-flex w-fit shrink-0 items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap [&_svg]:size-3',
    {
        variants: {
            variant: {
                default: 'border-transparent bg-primary/10 text-primary',
                secondary: 'border-transparent bg-secondary text-secondary-foreground',
                highlight: 'border-transparent bg-highlight/15 text-orange-800 dark:text-highlight',
                warning: 'border-transparent bg-warning/15 text-amber-800 dark:text-warning',
                info: 'border-transparent bg-info/15 text-blue-800 dark:text-info',
                destructive: 'border-transparent bg-destructive/15 text-red-800 dark:text-destructive',
                outline: 'text-foreground',
            },
        },
        defaultVariants: { variant: 'default' },
    },
);

export type BadgeVariants = VariantProps<typeof badgeVariants>;
