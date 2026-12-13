import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { dashboard, home, logout } from '@/routes';

/**
 * A quiet frame for setting up a studio: the Terumbu mark, a way back or
 * out, and the form on white paper.
 */
export default function OnboardingLayout({
    children,
}: {
    children: ReactNode;
}) {
    const { currentTeam } = usePage().props;

    return (
        <div className="min-h-svh bg-white text-body text-ink">
            <header className="flex h-16 items-center justify-between gap-4 border-b border-line px-5 sm:px-8">
                <Link
                    href={currentTeam ? dashboard(currentTeam.slug) : home()}
                    className="flex items-center gap-2.5 rounded-control"
                >
                    <img
                        src="/brand/terumbu-icon.svg"
                        alt=""
                        className="size-8"
                    />
                    <span className="text-subheading font-bold tracking-tight">
                        terumbu
                    </span>
                </Link>

                {currentTeam ? (
                    <Link
                        href={dashboard(currentTeam.slug)}
                        className="flex min-h-11 items-center font-semibold underline decoration-line-strong underline-offset-4"
                    >
                        Kembali ke {currentTeam.name}
                    </Link>
                ) : (
                    <Link
                        href={logout()}
                        as="button"
                        onClick={() => router.flushAll()}
                        className="flex min-h-11 items-center font-semibold underline decoration-line-strong underline-offset-4"
                    >
                        Keluar
                    </Link>
                )}
            </header>

            <main className="mx-auto w-full max-w-xl px-5 py-10 sm:py-16">
                {children}
            </main>
        </div>
    );
}
