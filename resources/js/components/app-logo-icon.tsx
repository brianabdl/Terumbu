import type { SVGAttributes } from 'react';

/**
 * Terumbu logomark: a "t" in a rounded square with a coral notch.
 * Navy square on light backgrounds, inverted to a white square in dark mode.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 120 120"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <rect
                width="120"
                height="120"
                rx="28"
                className="fill-brand-navy dark:fill-white"
            />
            <path
                d="M52 20V70C52 83 60 90 72 90H82"
                strokeWidth="20"
                fill="none"
                className="stroke-white dark:stroke-brand-navy"
            />
            <rect
                x="30"
                y="36"
                width="38"
                height="18"
                className="fill-white dark:fill-brand-navy"
            />
            <path d="M72 36H90L84 54H72Z" className="fill-brand-coral" />
        </svg>
    );
}
