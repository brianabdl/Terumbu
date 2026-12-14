import { Head, Link } from '@inertiajs/react';
import { home } from '@/routes';

/**
 * An unpublished or unknown studio profile (F12 §6).
 */
export default function StudioMissing() {
    return (
        <>
            <Head title="Profil tidak tersedia" />
            <main className="mx-auto grid max-w-xl place-items-center gap-4 px-5 py-24 text-center">
                <img src="/brand/terumbu-icon.svg" alt="" className="size-12" />
                <h1 className="text-heading font-bold">
                    Profil studio ini tidak tersedia.
                </h1>
                <Link
                    href={home()}
                    className="font-semibold underline decoration-line-strong underline-offset-4"
                >
                    Ke beranda Terumbu
                </Link>
            </main>
        </>
    );
}
