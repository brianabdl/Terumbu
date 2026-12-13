import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';

/**
 * Button styles from DESIGN.md section 8. Returns a class string, so it works
 * on <button>, <a> and Inertia's <Link> alike.
 */
export const reefButton = cva(
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-control font-semibold whitespace-nowrap transition-colors duration-150 ease-reef select-none focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:pointer-events-none disabled:border-line disabled:bg-paper disabled:text-ink-muted [&_svg]:size-4.5 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'bg-ink text-white hover:bg-ink-hover',
                outline:
                    'border border-line-strong bg-white text-ink hover:border-ink hover:bg-paper',
                inverse: 'bg-white text-ink hover:bg-paper',
                'outline-inverse':
                    'border border-white/35 text-white hover:border-white hover:bg-white/10',
                danger: 'bg-danger text-white hover:brightness-110',
            },
            size: {
                md: 'h-12 px-5 text-button',
                sm: 'h-11 px-4 text-button',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'md',
        },
    },
);

export type ReefButtonProps = VariantProps<typeof reefButton>;
