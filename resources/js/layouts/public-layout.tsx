import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { privacy } from '@/routes';

/**
 * The frame for pages people reach without a studio account: the client
 * tracker and the privacy notice. No app navigation; Terumbu appears only
 * in the footer, so the studio's identity leads (F09 §8).
 */
export default function PublicLayout({ children }: { children: ReactNode }) {
    // The footer lines up with the page column: the tracker entry stays
    // phone-wide, the project and design review widen on larger screens.
    const component = usePage().component;
    const width =
        component === 'privacy' || component === 'error'
            ? 'max-w-2xl'
            : component.startsWith('studio-')
              ? 'max-w-5xl'
              : component === 'tracker/show'
                ? 'max-w-[480px] md:max-w-[640px] lg:max-w-[1100px]'
                : component === 'tracker/design'
                  ? 'max-w-[1100px]'
                  : 'max-w-[480px]';

    return (
        <div className="flex min-h-svh flex-col bg-paper text-body text-ink">
            <div className="flex-1">{children}</div>

            <footer
                className={cn(
                    'mx-auto flex w-full flex-wrap items-center justify-between gap-3 px-5 py-8 text-small text-ink-muted',
                    width,
                )}
            >
                <span className="flex items-center gap-2">
                    <img
                        src="/brand/terumbu-icon.svg"
                        alt=""
                        className="size-5"
                    />
                    terumbu
                </span>
                <Link
                    href={privacy()}
                    className="flex min-h-11 items-center font-semibold underline decoration-line-strong underline-offset-4 hover:text-ink"
                >
                    Kebijakan privasi
                </Link>
            </footer>
        </div>
    );
}
