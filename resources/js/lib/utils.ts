import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/**
 * Knows the design-system text sizes, so `text-small` is not mistaken for a
 * color, and the radius tokens, so `rounded-control` replaces `rounded-md`.
 */
const twMerge = extendTailwindMerge({
    extend: {
        theme: {
            radius: ['control', 'panel', 'sheet'],
        },
        classGroups: {
            'font-size': [
                {
                    text: [
                        'display',
                        'title',
                        'heading',
                        'subheading',
                        'body',
                        'small',
                        'button',
                    ],
                },
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}
