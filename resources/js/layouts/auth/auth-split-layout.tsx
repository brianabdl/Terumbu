import { Link } from '@inertiajs/react';
import HeroTrackerCard from '@/components/landing/hero-tracker-card';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Sign-in and sign-up frame: the form on white paper, and on wide screens a
 * deep-sea sheet with the drafting grid showing what the studio's clients
 * see, the tracker whose reef meter grows one stage once the page loads.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh bg-white font-sans text-body text-ink antialiased lg:grid-cols-2">
            <div className="flex flex-col px-5 py-5 sm:px-8 lg:px-12">
                <Link
                    href={home()}
                    className="flex w-fit items-center gap-2.5 rounded-control focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-focus"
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

                <main className="mx-auto flex w-full max-w-100 flex-1 flex-col justify-center py-12">
                    <h1 className="text-title font-bold">{title}</h1>
                    {description && (
                        <p className="mt-3 text-ink-muted">{description}</p>
                    )}
                    <div className="mt-8">{children}</div>
                </main>
            </div>

            <aside className="hidden flex-col justify-center rounded-sheet bg-ink bg-drafting-grid px-12 py-12 text-white lg:m-3 lg:flex xl:px-16">
                <div className="mx-auto w-full max-w-92">
                    <h2 className="text-heading font-bold">
                        Klien melihat proyeknya sendiri
                    </h2>
                    <p className="mt-3 text-white/75">
                        Setiap proyek punya satu tautan. Klien membukanya dari
                        WhatsApp untuk melihat tahap, meninjau desain dan
                        memberi persetujuan, tanpa membuat akun.
                    </p>
                    <HeroTrackerCard className="mt-10" />
                </div>
            </aside>
        </div>
    );
}
