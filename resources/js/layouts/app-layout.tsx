import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import StudioSwitcher from '@/components/studio-switcher';
import UserMenu from '@/components/user-menu';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useStudioNavigation } from '@/hooks/use-studio-navigation';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

/**
 * The studio app frame (DESIGN.md section 7): a paper sidebar with the
 * studio, its sections and the signed-in person on wide screens; a slim top
 * bar and a 64px bottom tab bar on phones.
 */
export default function AppLayout({ children }: { children: ReactNode }) {
    const items = useStudioNavigation();
    const activeHref = useActiveHref(items);

    return (
        <div className="min-h-svh bg-white text-body text-ink md:grid md:grid-cols-[17rem_minmax(0,1fr)]">
            <aside className="sticky top-0 hidden h-svh flex-col gap-6 border-r border-line bg-paper p-4 md:flex">
                <StudioSwitcher />

                {items.length > 0 && (
                    <nav aria-label="Studio">
                        <ul className="grid gap-1">
                            {items.map((item) => (
                                <li key={toUrl(item.href)}>
                                    <SidebarLink
                                        item={item}
                                        active={toUrl(item.href) === activeHref}
                                    />
                                </li>
                            ))}
                        </ul>
                    </nav>
                )}

                <div className="mt-auto grid gap-4 border-t border-line pt-4">
                    <UserMenu />
                    <p className="flex items-center gap-2 px-2 text-small text-ink-muted">
                        <img
                            src="/brand/terumbu-icon.svg"
                            alt=""
                            className="size-5"
                        />
                        terumbu
                    </p>
                </div>
            </aside>

            <div className="flex min-h-svh min-w-0 flex-col">
                <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-line bg-white px-3 md:hidden">
                    <StudioSwitcher compact />
                    <UserMenu compact />
                </header>

                <main
                    className={cn(
                        'mx-auto w-full max-w-7xl flex-1 px-4 py-6 md:px-10 md:py-10',
                        items.length > 0 && 'pb-28 md:pb-10',
                    )}
                >
                    {children}
                </main>
            </div>

            {items.length > 0 && (
                <nav
                    aria-label="Studio"
                    className="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
                >
                    <ul
                        className="grid h-16"
                        style={{
                            gridTemplateColumns: `repeat(${items.length}, minmax(0, 1fr))`,
                        }}
                    >
                        {items.map((item) => (
                            <li key={toUrl(item.href)}>
                                <TabLink
                                    item={item}
                                    active={toUrl(item.href) === activeHref}
                                />
                            </li>
                        ))}
                    </ul>
                </nav>
            )}
        </div>
    );
}

/**
 * The nav item for the current page: the one whose address is the longest
 * match, so *Studio* is not lit while *Tim* (a page under it) is open.
 */
function useActiveHref(items: NavItem[]): string | null {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        items
            .map((item) => toUrl(item.href))
            .filter((href) => isCurrentOrParentUrl(href))
            .sort((a, b) => b.length - a.length)[0] ?? null
    );
}

function SidebarLink({ item, active }: { item: NavItem; active: boolean }) {
    const Icon = item.icon;

    return (
        <Link
            href={item.href}
            prefetch
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex min-h-11 items-center gap-3 rounded-control border px-3 transition-colors duration-150 ease-reef',
                active
                    ? 'border-line bg-white font-semibold text-ink'
                    : 'border-transparent text-ink-muted hover:bg-white/70 hover:text-ink',
            )}
        >
            {Icon && <Icon className="size-5" aria-hidden="true" />}
            {item.title}
        </Link>
    );
}

function TabLink({ item, active }: { item: NavItem; active: boolean }) {
    const Icon = item.icon;

    return (
        <Link
            href={item.href}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex h-full flex-col items-center justify-center gap-1 border-t-2 text-small',
                active
                    ? 'border-ink font-semibold text-ink'
                    : 'border-transparent text-ink-muted',
            )}
        >
            {Icon && <Icon className="size-5" aria-hidden="true" />}
            {item.title}
        </Link>
    );
}
